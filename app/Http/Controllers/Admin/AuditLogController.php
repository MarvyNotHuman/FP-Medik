<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CdsEvaluation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'cds'); // cds | system
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $ruleFilter = trim((string) $request->query('rule', ''));
        $statusFilter = $request->query('status', 'all'); // all | risk | safety

        $evaluations = $this->buildEvaluationQuery($dateFrom, $dateTo, $ruleFilter, $statusFilter)
            ->paginate(15)
            ->withQueryString();

        $systemLogs = AuditLog::query()
            ->with('actor:id,name,role')
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->orderByDesc('created_at')
            ->paginate(15, ['*'], 'sys_page')
            ->withQueryString();

        return view('admin.audit-log', [
            'tab' => $tab,
            'evaluations' => $evaluations,
            'systemLogs' => $systemLogs,
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'rule' => $ruleFilter,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $ruleFilter = trim((string) $request->query('rule', ''));
        $statusFilter = $request->query('status', 'all');

        $rows = $this->buildEvaluationQuery($dateFrom, $dateTo, $ruleFilter, $statusFilter)
            ->limit(2000)
            ->get();

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'CDS_AUDIT_CSV_EXPORTED',
            'object_type' => 'cds_evaluations',
            'object_id' => null,
            'details' => [
                'exported_rows' => $rows->count(),
                'filters' => compact('dateFrom', 'dateTo', 'ruleFilter', 'statusFilter'),
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        $filename = 'campuswell-audit-cds-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Waktu Evaluasi',
                'NIM Mahasiswa',
                'Level Akhir',
                'Skor F',
                'Skor M',
                'Rule IDs',
                'Tanda Bahaya',
                'Urgensi',
                'Versi Aturan',
                'Ditekan Cooldown/Snooze',
            ]);

            foreach ($rows as $eval) {
                $safety = is_array($eval->safety) ? $eval->safety : [];
                $triggered = ($safety['triggered'] ?? false) ? 'Ya' : 'Tidak';
                $urgency = $safety['urgency'] ?? '-';
                $ruleIds = is_array($eval->rule_ids) ? implode('; ', $eval->rule_ids) : '';

                fputcsv($handle, [
                    $this->neutralizeCsvFormula($eval->created_at?->toDateTimeString() ?? '-'),
                    $this->neutralizeCsvFormula($eval->user?->nim ?? ('User#'.$eval->user_id)),
                    $this->neutralizeCsvFormula($eval->final_level),
                    $this->neutralizeCsvFormula($eval->fatigue_score),
                    $this->neutralizeCsvFormula($eval->gastric_score),
                    $this->neutralizeCsvFormula($ruleIds),
                    $this->neutralizeCsvFormula($triggered),
                    $this->neutralizeCsvFormula($urgency),
                    $this->neutralizeCsvFormula($eval->rules_version ?? '2.2.0'),
                    $this->neutralizeCsvFormula($eval->cooldown_suppressed ? 'Ya' : 'Tidak'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildEvaluationQuery(?string $dateFrom, ?string $dateTo, string $ruleFilter, string $statusFilter)
    {
        return CdsEvaluation::query()
            ->with(['user:id,name,nim', 'habitLog:id,sleep_hours,meal_freq,stress_level,severity,complaints'])
            ->where(function ($q) use ($statusFilter) {
                if ($statusFilter === 'safety') {
                    $q->where('safety->triggered', true);
                } elseif ($statusFilter === 'risk') {
                    $q->where('final_level', 'PERLU_PERHATIAN');
                } else {
                    $q->where('final_level', 'PERLU_PERHATIAN')
                        ->orWhere('safety->triggered', true);
                }
            })
            ->when($dateFrom, fn ($q) => $q->whereDate('date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('date', '<=', $dateTo))
            ->when($ruleFilter !== '', fn ($q) => $q->where('rule_ids', 'like', "%{$ruleFilter}%"))
            ->orderByDesc('created_at');
    }

    private function neutralizeCsvFormula(mixed $value): mixed
    {
        if (! is_string($value) || preg_match('/^[=+\-@\t\r]/', $value) !== 1) {
            return $value;
        }

        return "'".$value;
    }
}
