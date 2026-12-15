<?php

namespace Database\Seeders;

use App\Models\CdsCase;
use Illuminate\Database\Seeder;

class CbrCasesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (range(1, 30) as $index) {
            $risk = $index <= 15;
            $features = [
                'avg_sleep' => $risk ? 0.65 + (($index % 4) * 0.02) : 0.22 + (($index % 3) * 0.02),
                'max_sleep_streak' => $risk ? 0.55 + (($index % 3) * 0.05) : 0.10,
                'avg_meal_freq' => $risk ? 0.65 + (($index % 3) * 0.03) : 0.10,
                'trigger_day_ratio' => $risk ? 0.65 : 0.10,
                'late_eating_ratio' => $risk ? 0.70 : 0.15,
                'avg_stress' => $risk ? 0.78 : 0.35,
                'gastric_complaint_ratio' => $risk ? 0.60 : 0.10,
                'avg_freshness' => $risk ? 0.35 : 0.75,
            ];

            CdsCase::updateOrCreate(
                ['case_id' => sprintf('SYN-V22-%03d', $index)],
                [
                    'source' => 'synthetic',
                    'status' => 'approved',
                    'features' => $features,
                    'outcome' => $risk ? 'PERLU_PERHATIAN' : 'NORMAL',
                    'expert_label' => $risk
                        ? 'Label sintetis: risiko simulasi; bukan hasil tinjauan klinis'
                        : 'Label sintetis: normal simulasi; bukan hasil tinjauan klinis',
                    'rules_version' => '2.2.0',
                ]
            );
        }
    }
}
