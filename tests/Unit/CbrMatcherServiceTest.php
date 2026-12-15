<?php

namespace Tests\Unit;

use App\Models\CdsCase;
use App\Services\CbrMatcherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CbrMatcherServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_feature_vector_uses_specification_normalization_and_handles_fasting_and_missing_days(): void
    {
        $service = new CbrMatcherService;
        $timeline = [
            [
                'date' => '2026-12-01',
                'sleep_hours' => 5,
                'meal_freq' => 0,
                'food_categories' => ['Pedas'],
                'daily_flags' => ['puasa'],
                'late_eating_hours' => 1,
                'stress_level' => 3,
                'complaints' => ['tidak_ada'],
                'freshness' => 2,
            ],
            null,
            [
                'date' => '2026-12-03',
                'sleep_hours' => 5,
                'meal_freq' => 3,
                'food_categories' => ['Netral'],
                'daily_flags' => [],
                'late_eating_hours' => null,
                'stress_level' => 2,
                'complaints' => ['tidak_ada'],
                'freshness' => 4,
            ],
            [
                'date' => '2026-11-24',
                'sleep_hours' => 1,
                'meal_freq' => 1,
                'food_categories' => ['Asam'],
                'daily_flags' => [],
                'late_eating_hours' => 1,
                'stress_level' => 5,
                'complaints' => ['perih'],
                'freshness' => 1,
            ],
        ];

        $features = $service->featureVector($timeline, $this->cbrConfig());

        $this->assertSame([
            'avg_sleep' => 1 - (5 / 9),
            'max_sleep_streak' => 1 / 7,
            'avg_meal_freq' => 0.0,
            'trigger_day_ratio' => 0.5,
            'late_eating_ratio' => 0.5,
            'avg_stress' => 0.375,
            'gastric_complaint_ratio' => 0.0,
            'avg_freshness' => 0.5,
        ], $features);

        $allFastingFeatures = $service->featureVector([
            [
                'date' => '2026-12-03',
                'sleep_hours' => 7.5,
                'meal_freq' => 0,
                'daily_flags' => ['puasa'],
            ],
        ], $this->cbrConfig());

        $this->assertSame(0.5, $allFastingFeatures['avg_meal_freq']);
    }

    public function test_synthetic_cases_are_excluded_unless_explicitly_enabled_for_demo(): void
    {
        foreach (range(1, 30) as $index) {
            CdsCase::create([
                'case_id' => "SYN-{$index}",
                'source' => 'synthetic',
                'status' => 'approved',
                'features' => [],
                'outcome' => 'PERLU_PERHATIAN',
            ]);
        }

        $result = (new CbrMatcherService)->match([], $this->cbrConfig());

        $this->assertFalse($result['enabled']);
        $this->assertSame(0, $result['approved_case_count']);

        $demoConfig = array_merge($this->cbrConfig(), [
            'demo_mode' => true,
            'include_synthetic_cases' => true,
        ]);
        $demoResult = (new CbrMatcherService)->match([], $demoConfig);

        $this->assertTrue($demoResult['enabled']);
        $this->assertSame(30, $demoResult['approved_case_count']);
    }

    public function test_cbr_requires_30_approved_cases_and_three_risk_neighbors(): void
    {
        $features = [
            'avg_sleep' => 0.5,
            'max_sleep_streak' => 0.3,
            'avg_meal_freq' => 0.4,
            'trigger_day_ratio' => 0.6,
            'late_eating_ratio' => 0.7,
            'avg_stress' => 0.8,
            'gastric_complaint_ratio' => 0.6,
            'avg_freshness' => 0.4,
        ];

        foreach (range(1, 30) as $index) {
            CdsCase::create([
                'case_id' => "CASE-{$index}",
                'source' => 'synthetic',
                'status' => 'approved',
                'features' => array_map(
                    static fn (float $value): float => $value + (($index <= 3) ? 0.01 : 0.25),
                    $features
                ),
                'outcome' => $index <= 3 ? 'PERLU_PERHATIAN' : 'NORMAL',
                'rules_version' => '2.2.0',
            ]);
        }

        $result = (new CbrMatcherService)->match(
            $features,
            [
                'enabled' => true,
                'k' => 5,
                'similarity_min' => 0.80,
                'min_supporting' => 3,
                'min_approved_cases' => 30,
                'demo_mode' => true,
                'include_synthetic_cases' => true,
                'weights' => [
                    'avg_sleep' => 0.15,
                    'max_sleep_streak' => 0.15,
                    'avg_meal_freq' => 0.10,
                    'trigger_day_ratio' => 0.10,
                    'late_eating_ratio' => 0.10,
                    'avg_stress' => 0.10,
                    'gastric_complaint_ratio' => 0.15,
                    'avg_freshness' => 0.15,
                ],
            ]
        );

        $this->assertTrue($result['enabled']);
        $this->assertSame('RISIKO', $result['result']);
        $this->assertSame(3, $result['supporting_count']);
        $this->assertGreaterThanOrEqual(0.80, $result['top_similarity']);
    }

    /**
     * @return array<string, mixed>
     */
    private function cbrConfig(): array
    {
        return [
            'enabled' => true,
            'k' => 5,
            'similarity_min' => 0.80,
            'min_supporting' => 3,
            'min_approved_cases' => 30,
            'demo_mode' => false,
            'include_synthetic_cases' => false,
            'weights' => [
                'avg_sleep' => 0.15,
                'max_sleep_streak' => 0.15,
                'avg_meal_freq' => 0.10,
                'trigger_day_ratio' => 0.10,
                'late_eating_ratio' => 0.10,
                'avg_stress' => 0.10,
                'gastric_complaint_ratio' => 0.15,
                'avg_freshness' => 0.15,
            ],
            'trigger_foods' => ['Pedas', 'Asam', 'High-Caffeine', 'Alkohol'],
            'trigger_flags' => ['porsi_besar', 'rebahan', 'merokok', 'nsaid'],
            'specific_complaints' => ['perih', 'heartburn', 'regurgitasi', 'cepat_kenyang'],
            'gastric_complaints' => [
                'perih',
                'heartburn',
                'regurgitasi',
                'cepat_kenyang',
                'mual',
                'kembung',
            ],
        ];
    }
}
