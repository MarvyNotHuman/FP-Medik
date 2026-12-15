<?php

namespace Tests\Unit;

use App\Models\CdsCase;
use App\Services\CbrMatcherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CbrMatcherServiceTest extends TestCase
{
    use RefreshDatabase;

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
}
