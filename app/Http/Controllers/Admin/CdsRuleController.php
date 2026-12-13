<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CdsConfigVersion;
use App\Models\CdsEvaluation;
use App\Models\MedicalRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CdsRuleController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'rules'); // rules | safety | learning
        if (! in_array($tab, ['rules', 'safety', 'learning'], true)) {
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

        $safetyRules = [
            [
                'code' => 'RF-01',
                'symptom' => 'Muntah darah atau BAB berwarna hitam pekat (melena)',
                'urgency' => 'URGENT',
                'action' => 'Layar keselamatan penuh; arahkan segera ke IGD / fasilitas darurat terdekat.',
            ],
            [
                'code' => 'RF-02',
                'symptom' => 'Nyeri ulu hati atau dada sangat hebat yang menjalar / sesak napas',
                'urgency' => 'URGENT',
                'action' => 'Layar keselamatan penuh; hentikan aktivitas dan segera cari pertolongan medis.',
            ],
            [
                'code' => 'RF-03',
                'symptom' => 'Sulit menelan (disfagia) atau nyeri saat menelan yang memberat',
                'urgency' => 'SEGERA',
                'action' => 'Prioritas tinggi pada antrean konsultasi dokter klinik hari ini.',
            ],
            [
                'code' => 'RF-04',
                'symptom' => 'Muntah berulang hingga sulit masuk cairan / risiko dehidrasi',
                'urgency' => 'SEGERA',
                'action' => 'Prioritas tinggi pada antrean konsultasi dokter klinik hari ini.',
            ],
            [
                'code' => 'RF-05',
                'symptom' => 'Penurunan berat badan tanpa sebab jelas atau pucat/lemas berat',
                'urgency' => 'SEGERA',
                'action' => 'Rekomendasi pemeriksaan langsung ke dokter klinik kampus.',
            ],
        ];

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
            'learningCases' => $learningCases,
            'ruleStats' => $ruleStats,
        ]);
    }
}