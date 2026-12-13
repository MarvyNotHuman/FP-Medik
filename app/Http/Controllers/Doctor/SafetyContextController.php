<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Services\CdsEvaluatorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SafetyContextController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = $this->getSidebarTickets($request->user()->id);

        return view('doctor.consultation', [
            'tickets' => $tickets,
            'ticket' => null,
            'safetyContext' => null,
            'safetyTexts' => [],
            'messages' => collect(),
            'habitHistory' => collect(),
            'profileSummary' => null,
            'previousConsultations' => collect(),
        ]);
    }

    public function show(
        Request $request,
        ConsultTicket $ticket,
        CdsEvaluatorService $evaluator
    ): View {
        $doctorUser = $request->user();
        abort_unless($ticket->doctor_id === $doctorUser->id, 404);

        // Tandai pesan dari mahasiswa sebagai sudah dibaca
        $ticket->messages()
            ->where('sender_id', '!=', $doctorUser->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        // Ubah status accepted -> active saat dokter membuka ruang chat
        if ($ticket->status === 'accepted') {
            $ticket->update(['status' => 'active']);
        }

        $ticket->loadMissing(['student', 'medicalRecord', 'messages.sender:id,name,role']);

        $safetyContext = null;
        $habitHistory = collect();
        $profileSummary = null;

        if ($ticket->consent_share_data) {
            $ticket->loadMissing(['evaluation.habitLog']);
            $safety = $ticket->evaluation?->safety;

            if (is_array($safety) && ($safety['triggered'] ?? false)) {
                $safetyContext = [
                    'date' => $ticket->evaluation->date->toDateString(),
                    'safety' => $safety,
                    'complaint_detail' => $ticket->evaluation->habitLog?->complaint_detail ?? [],
                ];

                AuditLog::create([
                    'actor_id' => $doctorUser->id,
                    'action' => 'SAFETY_CONTEXT_VIEWED_BY_DOCTOR',
                    'object_type' => 'consult_tickets',
                    'object_id' => $ticket->id,
                    'details' => [
                        'evaluation_id' => $ticket->evaluation_id,
                        'urgency' => $safety['urgency'] ?? null,
                    ],
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }

            // Ambil tren habit 7 hari terakhir
            $habitHistory = HabitLog::query()
                ->where('user_id', $ticket->student_id)
                ->orderByDesc('date')
                ->limit(7)
                ->get()
                ->reverse()
                ->values();
        }

        // Profil hanya dimuat jika mahasiswa menyetujui consent_share_profile secara terpisah
        if ($ticket->consent_share_profile) {
            $ticket->loadMissing(['student.profile']);
            $profile = $ticket->student?->profile;

            if ($profile) {
                $profileSummary = $this->buildProfileSummary($profile);
            }
        }

        // Riwayat konsultasi sebelumnya antara mahasiswa ini dan dokter yang sedang login (RBAC)
        $previousConsultations = ConsultTicket::query()
            ->with(['medicalRecord', 'evaluation:id,final_level'])
            ->where('doctor_id', $doctorUser->id)
            ->where('student_id', $ticket->student_id)
            ->where('id', '!=', $ticket->id)
            ->where('status', 'closed')
            ->orderByDesc('closed_at')
            ->limit(5)
            ->get();

        $tickets = $this->getSidebarTickets($doctorUser->id);

        return view('doctor.consultation', [
            'tickets' => $tickets,
            'ticket' => $ticket,
            'safetyContext' => $safetyContext,
            'safetyTexts' => $evaluator->safetyTexts(),
            'messages' => $ticket->messages,
            'habitHistory' => $habitHistory,
            'profileSummary' => $profileSummary,
            'previousConsultations' => $previousConsultations,
        ]);
    }

    private function getSidebarTickets(int $doctorId)
    {
        return ConsultTicket::query()
            ->with([
                'student:id,name,nim',
                'messages' => fn ($q) => $q->latest('created_at')->limit(1),
            ])
            ->withCount([
                'messages as unread_count' => fn ($q) => $q
                    ->where('sender_id', '!=', $doctorId)
                    ->where('is_read', false),
            ])
            ->where('doctor_id', $doctorId)
            ->whereIn('status', ['requested', 'accepted', 'active', 'closed'])
            ->orderByRaw("CASE WHEN status IN ('accepted', 'active') THEN 0 WHEN status = 'requested' THEN 1 ELSE 2 END ASC")
            ->orderByDesc('accepted_at')
            ->orderByDesc('requested_at')
            ->limit(25)
            ->get();
    }

    private function buildProfileSummary($profile): array
    {
        $riskFactors = array_filter([
            'Riwayat Maag/GERD (P1)' => $this->formatValue($profile->p1_gastric_history),
            'Merokok (P2)' => $this->formatValue($profile->p2_smoking),
            'Pemakaian NSAID (P3)' => $this->formatValue($profile->p3_nsaid_usage),
            'Riwayat Tukak/Endoskopi (P5)' => $this->formatValue($profile->p5_ulcer_history),
            'Kortikosteroid (P6)' => $this->formatValue($profile->p6_corticosteroid_usage),
            'Alkohol (P7)' => $this->formatValue($profile->p7_alcohol_usage),
        ]);

        $clinicalDetails = [];
        if ($profile->consent_clinical_at) {
            $clinicalDetails = array_filter([
                'Tinggi / Berat (C1)' => $this->formatValue($profile->c1_height_weight),
                'Riwayat H. pylori (C2)' => $this->formatValue($profile->c2_h_pylori_history),
                'Keluarga Ca Lambung/Esofagus (C3)' => $this->formatValue($profile->c3_family_cancer_history),
                'Penyakit Penyerta (C4)' => $this->formatValue($profile->c4_comorbidities),
                'Kemungkinan Hamil (C5 - Privat)' => $this->formatValue($profile->c5_pregnancy_possibility),
                'Alergi Obat (C6)' => $this->formatValue($profile->c6_medication_allergies),
                'Obat Rutin Lain (C7)' => $this->formatValue($profile->c7_other_medications),
                'Jenis NSAID (C8)' => $this->formatValue($profile->c8_pain_medications),
                'Antasida/PPI Rutin (C9)' => $this->formatValue($profile->c9_otc_acid_suppressants),
            ]);
        }

        return [
            'risk_factors' => $riskFactors,
            'clinical_details' => $clinicalDetails,
        ];
    }

    private function formatValue(mixed $value): ?string
    {
        if (is_null($value) || $value === '' || $value === []) {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            $flattened = [];
            array_walk_recursive($value, function ($item) use (&$flattened) {
                if (! is_null($item) && $item !== '' && ! is_bool($item)) {
                    $flattened[] = (string) $item;
                }
            });

            return empty($flattened) ? null : implode(', ', $flattened);
        }

        return ucfirst(str_replace('_', ' ', (string) $value));
    }
}