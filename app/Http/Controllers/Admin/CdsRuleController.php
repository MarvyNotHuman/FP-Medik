<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CdsConfigVersion;
use App\Models\CdsEvaluation;
use App\Models\MedicalRecord;
use App\Services\AlertPolicyService;
use App\Services\CdsEvaluatorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CdsRuleController extends Controller
{
    public function index(
        Request $request,
        CdsEvaluatorService $evaluator,
        AlertPolicyService $alertPolicy
    ): View {
        $tab = $request->query('tab', 'rules'); // rules | safety | learning
        if (! in_array($tab, ['rules', 'safety', 'learning', 'config'], true)) {
            $tab = 'rules';
        }

        $activeConfig = CdsConfigVersion::orderByDesc('id')->first();
        $activeVersion = $activeConfig?->version ?? '2.2.0';

        $ruleGroups = [
            [
                'domain' => 'Kelelahan & Kualitas Istirahat (Skor F)',
                'badge' => 'FATIGUE',
                'rules' => [
                    [
                        'id' => 'F-01',
                        'name' => 'Durasi Tidur Kurang',
                        'condition' => 'Durasi tidur < 6 jam atau tingkat kesegaran ≤ 2/5',
                        'impact' => '+2 Skor F → Level Perhatian Mandiri',
                    ],
                    [
                        'id' => 'F-02',
                        'name' => 'Kelelahan Akumulatif & Stres Akademik',
                        'condition' => 'Tidur < 5 jam disertai stres ≥ 4/5 atau keluhan lelah berat',
                        'impact' => '+3 Skor F → Level Perlu Perhatian (Modal Alert)',
                    ],
                    [
                        'id' => 'F-K1',
                        'name' => 'Pola Begadang Beruntun',
                        'condition' => 'Tidur < 6 jam selama ≥ 3 hari dalam 7 hari terakhir',
                        'impact' => 'Eskalasi prioritas saran istirahat & manajemen beban',
                    ],
                ],
            ],
            [
                'domain' => 'Gangguan Asam Lambung / Dispepsia (Skor M)',
                'badge' => 'GASTRIC',
                'rules' => [
                    [
                        'id' => 'M-01',
                        'name' => 'Pola Makan Tidak Teratur / Pemicu Ringan',
                        'condition' => 'Frekuensi makan < 2x/hari atau konsumsi pedas/kafein tinggi',
                        'impact' => '+2 Skor M → Level Perhatian Mandiri',
                    ],
                    [
                        'id' => 'M-02',
                        'name' => 'Gejala Lambung Signifikan',
                        'condition' => 'Keluhan perih/mual/heartburn dengan keparahan ≥ 3/5',
                        'impact' => '+4 Skor M → Level Perlu Perhatian (Rekomendasi Konsultasi)',
                    ],
                    [
                        'id' => 'M-K1',
                        'name' => 'Kombinasi Pemicu & Kebiasaan Rebahan',
                        'condition' => 'Makan < 2 jam sebelum tidur + riwayat maag/GERD (P1)',
                        'impact' => '+2 Skor M tambahan & edukasi pencegahan refluks',
                    ],
                ],
            ],
        ];

        $safetyRules = $evaluator->safetyRules();

        $learningCases = MedicalRecord::query()
            ->with(['doctor:id,name', 'student:id,nim', 'ticket:id,ticket_number,evaluation_id', 'ticket.evaluation:id,final_level,fatigue_score,gastric_score,rule_ids'])
            ->where('learning_flag', true)
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $ruleStats = [
            'total_evaluations' => CdsEvaluation::count(),
            'learning_cases_count' => MedicalRecord::where('learning_flag', true)->count(),
        ];

        return view('admin.cds-rules', [
            'tab' => $tab,
            'activeVersion' => $activeVersion,
            'activeConfig' => $activeConfig,
            'ruleGroups' => $ruleGroups,
            'safetyRules' => $safetyRules,
            'alertPolicy' => $alertPolicy->policySummary(),
            'configJson' => json_encode(
                $activeConfig?->config_json ?? json_decode(file_get_contents(config_path('cds_config.json')), true),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
            'learningCases' => $learningCases,
            'ruleStats' => $ruleStats,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'version' => ['required', 'string', 'max:20', 'unique:cds_config_versions,version'],
            'notes' => ['nullable', 'string', 'max:255'],
            'config_json' => ['required', 'string'],
        ], [
            'version.unique' => 'Versi konfigurasi ini sudah pernah digunakan.',
            'config_json.required' => 'Konfigurasi JSON wajib diisi.',
        ]);

        try {
            $config = json_decode($validated['config_json'], true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw ValidationException::withMessages([
                'config_json' => 'JSON konfigurasi tidak valid.',
            ]);
        }

        if (! is_array($config)) {
            throw ValidationException::withMessages([
                'config_json' => 'Konfigurasi harus berupa objek JSON.',
            ]);
        }

        if (($config['rules_version'] ?? null) !== $validated['version']) {
            throw ValidationException::withMessages([
                'config_json' => 'rules_version harus sama dengan versi konfigurasi.',
            ]);
        }

        try {
            $evaluator = new CdsEvaluatorService($config);
            $evaluator->habitInputOptions();
            $evaluator->safetyTexts();
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages([
                'config_json' => 'Konfigurasi tidak memenuhi kontrak CDS yang diperlukan.',
            ]);
        }

        CdsConfigVersion::create([
            'version' => $validated['version'],
            'config_json' => $config,
            'changed_by' => $request->user()->id,
            'approved_by_expert' => false,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('admin.cds-rules', ['tab' => 'config'])
            ->with('success', "Konfigurasi CDS {$validated['version']} berhasil disimpan dan diaktifkan.");
    }
}
