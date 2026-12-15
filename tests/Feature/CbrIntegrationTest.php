<?php

namespace Tests\Feature;

use App\Models\CdsCase;
use App\Models\CdsConfigVersion;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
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
            'avg_sleep' => 1 - (6.5 / 9),
            'max_sleep_streak' => 0,
            'avg_meal_freq' => 0,
            'trigger_day_ratio' => 0.0,
            'late_eating_ratio' => 0.0,
            'avg_stress' => 0.5,
            'gastric_complaint_ratio' => 0.0,
            'avg_freshness' => 0.75,
        ];
        $this->enableCbr();

        foreach (range(1, 30) as $index) {
            CdsCase::create([
                'case_id' => "CBR-INT-{$index}",
                'source' => 'consultation',
                'status' => 'approved',
                'features' => $index <= 3 ? $features : array_fill_keys(array_keys($features), 0.95),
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
            ->assertJsonPath('evaluation.cbr.applied', true)
            ->assertJsonFragment(['CBR-01']);
    }

    public function test_cbr_does_not_promote_a_self_care_result_without_minimum_evidence(): void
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
            'avg_sleep' => 1 - (5.5 / 9),
            'max_sleep_streak' => 1 / 7,
            'avg_meal_freq' => 0,
            'trigger_day_ratio' => 0,
            'late_eating_ratio' => 0,
            'avg_stress' => 0.5,
            'gastric_complaint_ratio' => 0,
            'avg_freshness' => 0.25,
        ];
        $this->enableCbr();
        $this->createApprovedCases($features);

        $this->actingAs($student)
            ->postJson(route('student.habit-logs.store'), [
                'sleep_hours' => 5.5,
                'meal_freq' => 3,
                'food_categories' => ['Netral'],
                'late_eating_hours' => 3,
                'stress_level' => 3,
                'complaints' => ['tidak_ada'],
                'freshness' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('evaluation.final_level', 'PERHATIAN_MANDIRI')
            ->assertJsonPath('evaluation.cbr.result', 'RISIKO')
            ->assertJsonPath('evaluation.cbr.applied', false);

        $this->assertDatabaseHas('cds_evaluations', [
            'user_id' => $student->id,
            'final_level' => 'PERHATIAN_MANDIRI',
        ]);
    }

    public function test_cbr_failure_is_reported_without_blocking_rbr_evaluation(): void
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
        $this->enableCbr();
        Log::shouldReceive('warning')
            ->once()
            ->with('CBR matching failed; retaining the RBR evaluation.', \Mockery::type('array'));
        Schema::drop('cds_cases');

        $this->actingAs($student)
            ->postJson(route('student.habit-logs.store'), [
                'sleep_hours' => 5.5,
                'meal_freq' => 3,
                'food_categories' => ['Netral'],
                'late_eating_hours' => 3,
                'stress_level' => 3,
                'complaints' => ['tidak_ada'],
                'freshness' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('evaluation.final_level', 'PERHATIAN_MANDIRI')
            ->assertJsonPath('evaluation.cbr.error', 'matcher_unavailable');

        $this->assertDatabaseHas('cds_evaluations', [
            'user_id' => $student->id,
            'final_level' => 'PERHATIAN_MANDIRI',
        ]);
    }

    /**
     * @param  array<string, float>  $features
     */
    private function createApprovedCases(array $features): void
    {
        foreach (range(1, 30) as $index) {
            CdsCase::create([
                'case_id' => "CBR-TEST-{$index}",
                'source' => 'consultation',
                'status' => 'approved',
                'features' => $index <= 3
                    ? $features
                    : array_fill_keys(array_keys($features), 0.95),
                'outcome' => $index <= 3 ? 'PERLU_PERHATIAN' : 'NORMAL',
                'rules_version' => '2.2.0',
            ]);
        }
    }

    private function enableCbr(): void
    {
        $config = json_decode(file_get_contents(config_path('cds_config.json')), true, 512, JSON_THROW_ON_ERROR);
        $config['cbr']['enabled'] = true;
        CdsConfigVersion::create([
            'version' => '2.2.1',
            'config_json' => $config,
            'approved_by_expert' => false,
        ]);
    }
}
