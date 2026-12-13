<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CdsConfigVersion;
use App\Models\CdsEvaluation;
use App\Models\ConsultTicket;
use App\Models\User;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $activeStudentsCount = User::where('role', 'student')
            ->where('verification_status', 'verified')
            ->count();

        $activeDoctorsCount = User::where('role', 'doctor')
            ->where('verification_status', 'verified')
            ->count();

        $pendingVerifications = User::where('role', 'student')
            ->where('verification_status', 'pending')
            ->orderBy('created_at')
            ->limit(5)
            ->get();

        $pendingVerificationCount = User::where('role', 'student')
            ->where('verification_status', 'pending')
            ->count();

        $todayEvaluationsCount = CdsEvaluation::whereDate('date', today())->count();

        // Proporsi Level CDS (7 hari terakhir)
        $recentEvals = CdsEvaluation::whereDate('date', '>=', now()->subDays(7))->get();
        $totalRecent = max($recentEvals->count(), 1);

        $normalCount = $recentEvals->where('final_level', 'NORMAL')->count();
        $selfCount = $recentEvals->where('final_level', 'PERHATIAN_MANDIRI')->count();
        $riskCount = $recentEvals->where('final_level', 'PERLU_PERHATIAN')->count();

        $proportions = [
            'normal' => round(($normalCount / $totalRecent) * 100, 1),
            'self' => round(($selfCount / $totalRecent) * 100, 1),
            'risk' => round(($riskCount / $totalRecent) * 100, 1),
            'total_evals' => $recentEvals->count(),
        ];

        // Metrik Anti Alert-Fatigue (7 hari terakhir, Spesifikasi CDS v2.2 bagian 13)
        $modalShownCount = $recentEvals->filter(function ($e) {
            $ui = is_array($e->ui) ? $e->ui : [];
            return ! empty($ui['modal']);
        })->count();

        $safetyShownCount = $recentEvals->filter(function ($e) {
            $safety = is_array($e->safety) ? $e->safety : [];
            return (bool) ($safety['triggered'] ?? false);
        })->count();

        $dismissedCount = AuditLog::where('action', 'like', '%DISMISS%')
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $alertTicketsCount = ConsultTicket::where('source', 'alert')
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $activeStudentsDenominator = max($activeStudentsCount, 1);
        $modalDenominator = max($modalShownCount, 1);

        $fatigueMetrics = [
            'avg_modal_per_user_week' => round($modalShownCount / $activeStudentsDenominator, 2),
            'modal_shown_total' => $modalShownCount,
            'dismiss_ratio_pct' => $modalShownCount > 0 ? round(($dismissedCount / $modalDenominator) * 100, 1) : 0,
            'consult_conversion_pct' => $modalShownCount > 0 ? round(($alertTicketsCount / $modalDenominator) * 100, 1) : 0,
            'safety_screen_count' => $safetyShownCount,
        ];

        $activeRuleVersion = CdsConfigVersion::orderByDesc('id')->first()?->version ?? '2.2.0';

        return view('admin.dashboard', [
            'stats' => [
                'active_students' => $activeStudentsCount,
                'active_doctors' => $activeDoctorsCount,
                'pending_verifications' => $pendingVerificationCount,
                'today_evaluations' => $todayEvaluationsCount,
                'rule_version' => $activeRuleVersion,
            ],
            'proportions' => $proportions,
            'fatigueMetrics' => $fatigueMetrics,
            'pendingVerifications' => $pendingVerifications,
        ]);
    }
}