<?php

namespace Tests\Feature;

use App\Models\CdsCase;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CbrIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cbr_can_raise_a_self_care_rbr_result_when_supporting_cases_are_available(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        UserProfile::create([
            'user_id' => $student->id,
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'p5_ulcer_history' => 'Tidak',
            'p6_corticosteroid_usage' => 'Tidak',
            'p7_alcohol_usage' => 'Tidak',
            'consent_at' => now(),
        ]);

        $features = [
            'avg_sleep' => 0.65,
            'max_sleep_streak' => 0.0,
            'avg_meal_freq' => 0.6,
            'trigger_day_ratio' => 0.0,
            'late_eating_ratio' => 0.0,
            'avg_stress' => 0.5,
            'gastric_complaint_ratio' => 0.0,
            'avg_freshness' => 0.25,
        ];

        foreach (range(1, 30) as $index) {
            CdsCase::create([
                'case_id' => "CBR-INT-{$index}",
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

        $this->actingAs($student)
            ->postJson(route('student.habit-logs.store'), [
                'sleep_hours' => 6.5,
                'meal_freq' => 3,
                'food_categories' => ['Netral'],
                'late_eating_hours' => 3,
                'stress_level' => 3,
                'complaints' => ['tidak_ada'],
                'freshness' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('evaluation.final_level', 'PERLU_PERHATIAN')
            ->assertJsonPath('evaluation.cbr.result', 'RISIKO')
            ->assertJsonFragment(['CBR-01']);
    }
}
