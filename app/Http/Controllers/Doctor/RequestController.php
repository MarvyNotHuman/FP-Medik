<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\ConsultTicket;
use App\Services\TicketLifecycleService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RequestController extends Controller
{
    public function index(Request $request, TicketLifecycleService $lifecycle): View
    {
        $doctorUser = $request->user();
        $lifecycle->expireStaleTickets();
        $filter = $request->query('filter', 'all'); // all | risk | oldest

        $query = ConsultTicket::query()
            ->with([
                'student:id,name,nim,email',
                'evaluation.habitLog',
            ])
            ->leftJoin('cds_evaluations', 'consult_tickets.evaluation_id', '=', 'cds_evaluations.id')
            ->select('consult_tickets.*')
            ->where('consult_tickets.doctor_id', $doctorUser->id)
            ->where('consult_tickets.status', 'requested');

        if ($filter === 'risk') {
            $query->where('consult_tickets.consent_share_data', true)
                ->where('cds_evaluations.final_level', 'PERLU_PERHATIAN');
        }

        if ($filter === 'oldest') {
            $query->orderBy('consult_tickets.requested_at', 'asc');
        } else {
            // Pengurutan default: alert Perlu Perhatian di atas, lalu terlama
            $query->orderByRaw("CASE WHEN consult_tickets.consent_share_data = 1 AND cds_evaluations.final_level = 'PERLU_PERHATIAN' THEN 0 ELSE 1 END ASC")
                ->orderBy('consult_tickets.requested_at', 'asc');
        }

        $tickets = $query->get();

        // Hitung total per tab filter
        $counts = [
            'all' => ConsultTicket::where('doctor_id', $doctorUser->id)
                ->where('status', 'requested')
                ->count(),
            'risk' => ConsultTicket::where('doctor_id', $doctorUser->id)
                ->where('status', 'requested')
                ->where('consent_share_data', true)
                ->whereHas('evaluation', fn ($q) => $q->where('final_level', 'PERLU_PERHATIAN'))
                ->count(),
        ];

        // Siapkan payload drawer pratinjau konteks (patuh consent_share_data)
        $previewPayloads = $tickets->mapWithKeys(function (ConsultTicket $ticket) use ($doctorUser) {
            $eval = $ticket->consent_share_data ? $ticket->evaluation : null;
            $log = $eval?->habitLog;

            $alerts = is_array($eval?->alerts) ? $eval->alerts : [];
            $reasons = collect($alerts)->flatMap(fn ($a) => $a['reasons'] ?? [])->values()->all();
            $safety = is_array($eval?->safety) ? $eval->safety : ['triggered' => false];

            $expiresAt = $ticket->expired_at
                ?? ($doctorUser->doctorProfile?->is_online
                    ? $ticket->requested_at?->copy()->addMinutes(30)
                    : null);

            return [
                $ticket->id => [
                    'id' => $ticket->id,
                    'ticket_number' => $ticket->ticket_number,
                    'student_name' => $ticket->student?->name ?? 'Mahasiswa',
                    'student_nim' => $ticket->student?->nim ?? '-',
                    'source' => $ticket->source === 'alert' ? 'Dari Alert CDS' : 'Menu Konsultasi',
                    'requested_at' => $ticket->requested_at?->translatedFormat('d M Y, H:i') ?? '-',
                    'waiting_human' => $ticket->requested_at?->diffForHumans() ?? '-',
                    'expiry_label' => $expiresAt
                        ? ($expiresAt->isPast() ? 'Kedaluwarsa' : 'Sisa '.now()->diffForHumans($expiresAt, ['syntax' => CarbonInterface::DIFF_ABSOLUTE]))
                        : 'Sampai jam praktik berikutnya',
                    'consent_share_data' => (bool) $ticket->consent_share_data,
                    'consent_share_profile' => (bool) $ticket->consent_share_profile,
                    'final_level' => $eval?->final_level,
                    'fatigue_score' => $eval?->fatigue_score,
                    'gastric_score' => $eval?->gastric_score,
                    'acute_hint' => (bool) ($eval?->acute_hint ?? false),
                    'safety' => $safety,
                    'reasons' => $reasons,
                    'complaints' => $log?->complaints ?? [],
                    'severity' => $log?->severity,
                    'sleep_hours' => $log?->sleep_hours,
                    'stress_level' => $log?->stress_level,
                    'accept_url' => route('doctor.requests.accept', $ticket),
                    'decline_url' => route('doctor.requests.decline', $ticket),
                ],
            ];
        });

        return view('doctor.requests', [
            'tickets' => $tickets,
            'filter' => $filter,
            'counts' => $counts,
            'previewPayloads' => $previewPayloads,
            'doctorIsOnline' => (bool) ($doctorUser->doctorProfile?->is_online ?? false),
        ]);
    }

    public function accept(
        Request $request,
        ConsultTicket $ticket,
        TicketLifecycleService $lifecycle
    ): RedirectResponse {
        abort_unless($ticket->doctor_id === $request->user()->id, 403);

        if ($lifecycle->expireTicket($ticket)) {
            return redirect()
                ->route('doctor.requests')
                ->with('error', 'Permintaan konsultasi ini telah kedaluwarsa.');
        }

        $accepted = DB::transaction(function () use ($ticket, $request): bool {
            $lockedTicket = ConsultTicket::query()
                ->whereKey($ticket->id)
                ->where('status', 'requested')
                ->lockForUpdate()
                ->first();

            if ($lockedTicket === null) {
                return false;
            }

            $lockedTicket->update([
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'TICKET_ACCEPTED_BY_DOCTOR',
                'object_type' => 'consult_tickets',
                'object_id' => $lockedTicket->id,
                'details' => [
                    'ticket_number' => $lockedTicket->ticket_number,
                    'student_id' => $lockedTicket->student_id,
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $accepted) {
            return redirect()
                ->route('doctor.requests')
                ->with('error', 'Permintaan konsultasi ini sudah diproses atau tidak lagi aktif.');
        }

        return redirect()
            ->route('doctor.consultation.show', $ticket)
            ->with('success', 'Permintaan konsultasi diterima. Sesi chat dimulai.');
    }

    public function decline(Request $request, ConsultTicket $ticket): RedirectResponse
    {
        abort_unless($ticket->doctor_id === $request->user()->id, 403);

        if ($ticket->status !== 'requested') {
            return redirect()
                ->route('doctor.requests')
                ->with('error', 'Permintaan konsultasi ini tidak dapat ditolak.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'reason.required' => 'Alasan penolakan singkat wajib diisi.',
            'reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $declined = DB::transaction(function () use ($ticket, $request, $validated): bool {
            $lockedTicket = ConsultTicket::query()
                ->whereKey($ticket->id)
                ->where('status', 'requested')
                ->lockForUpdate()
                ->first();

            if ($lockedTicket === null) {
                return false;
            }

            $lockedTicket->update([
                'status' => 'declined',
                'decline_reason' => trim($validated['reason']),
                'closed_at' => now(),
            ]);

            ChatMessage::create([
                'ticket_id' => $lockedTicket->id,
                'sender_id' => $request->user()->id,
                'message' => '[Permintaan Dialihkan/Ditolak] Alasan: '.trim($validated['reason']),
                'is_read' => false,
                'created_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'TICKET_DECLINED_BY_DOCTOR',
                'object_type' => 'consult_tickets',
                'object_id' => $lockedTicket->id,
                'details' => [
                    'ticket_number' => $lockedTicket->ticket_number,
                    'reason' => trim($validated['reason']),
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $declined) {
            return redirect()
                ->route('doctor.requests')
                ->with('error', 'Permintaan konsultasi ini tidak dapat ditolak.');
        }

        return redirect()
            ->route('doctor.requests')
            ->with('success', 'Permintaan konsultasi ditolak. Mahasiswa dapat memilih dokter lain.');
    }
}
