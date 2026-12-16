<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\ConsultTicket;
use App\Services\TicketLifecycleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, TicketLifecycleService $lifecycle): View
    {
        $doctorUser = $request->user();
        $lifecycle->expireStaleTickets();
        $doctorProfile = $doctorUser->doctorProfile;

        // 4 Kartu Ringkasan (D-02)
        $waitingCount = ConsultTicket::query()
            ->where('doctor_id', $doctorUser->id)
            ->where('status', 'requested')
            ->count();

        $activeCount = ConsultTicket::query()
            ->where('doctor_id', $doctorUser->id)
            ->whereIn('status', ['accepted', 'active'])
            ->count();

        $completedTodayCount = ConsultTicket::query()
            ->where('doctor_id', $doctorUser->id)
            ->where('status', 'closed')
            ->whereDate('closed_at', today())
            ->count();

        $highRiskPatientsCount = ConsultTicket::query()
            ->where('doctor_id', $doctorUser->id)
            ->whereIn('status', ['requested', 'accepted', 'active'])
            ->where('consent_share_data', true)
            ->whereHas('evaluation', fn ($q) => $q->where('final_level', 'PERLU_PERHATIAN'))
            ->distinct('student_id')
            ->count('student_id');

        // Antrean 5 Permintaan Teratas: PERLU_PERHATIAN di atas, lalu terlama
        $pendingTickets = ConsultTicket::query()
            ->with(['student:id,name,nim', 'evaluation:id,final_level,alerts,safety'])
            ->leftJoin('cds_evaluations', 'consult_tickets.evaluation_id', '=', 'cds_evaluations.id')
            ->select('consult_tickets.*')
            ->where('consult_tickets.doctor_id', $doctorUser->id)
            ->where('consult_tickets.status', 'requested')
            ->orderByRaw("CASE WHEN consult_tickets.consent_share_data = 1 AND cds_evaluations.final_level = 'PERLU_PERHATIAN' THEN 0 ELSE 1 END ASC")
            ->orderBy('consult_tickets.requested_at', 'asc')
            ->limit(5)
            ->get();

        // Sesi Berlangsung (dengan pesan terakhir & hitung belum dibaca dari mahasiswa)
        $activeSessions = ConsultTicket::query()
            ->with([
                'student:id,name,nim',
                'messages' => fn ($q) => $q->latest('created_at')->limit(1),
            ])
            ->withCount([
                'messages as unread_count' => fn ($q) => $q
                    ->where('sender_id', '!=', $doctorUser->id)
                    ->where('is_read', false),
            ])
            ->where('doctor_id', $doctorUser->id)
            ->whereIn('status', ['accepted', 'active'])
            ->orderByDesc('accepted_at')
            ->limit(5)
            ->get();

        return view('doctor.dashboard', [
            'doctorProfile' => $doctorProfile,
            'stats' => [
                'waiting' => $waitingCount,
                'active' => $activeCount,
                'completed_today' => $completedTodayCount,
                'high_risk' => $highRiskPatientsCount,
            ],
            'pendingTickets' => $pendingTickets,
            'activeSessions' => $activeSessions,
        ]);
    }
}
