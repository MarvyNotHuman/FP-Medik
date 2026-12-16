<?php

namespace Tests\Feature;

use App\Models\BodyWeight;
use App\Models\CdsEvaluation;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WeeklyCheckin;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyCheckinAndWeightTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        UserProfile::create([
            'user_id' => $this->student->id,
            'p1_gastric_history' => 'Tidak',
            'p2_smoking' => 'Tidak',
            'p3_nsaid_usage' => 'Tidak',
            'p5_ulcer_history' => 'Tidak',
            'p6_corticosteroid_usage' => 'Tidak',
            'p7_alcohol_usage' => 'Tidak',
            'consent_at' => now(),
        ]);
    }

    public function test_weekly_checkin_applies_m_w2_and_counseling_referral(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 12:00:00'));

        foreach ([13, 14] as $day) {
            HabitLog::create([
                'user_id' => $this->student->id,
                'date' => Carbon::parse("2026-12-{$day}"),
                'sleep_hours' => 7,
                'meal_freq' => 3,
                'food_categories' => ['Netral'],
                'late_eating_hours' => 3,
                'stress_level' => 2,
                'complaints' => ['perih'],
                'freshness' => 4,
            ]);
        }

        HabitLog::create([
            'user_id' => $this->student->id,
            'date' => Carbon::today(),
            'sleep_hours' => 7,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => ['tidak_ada'],
            'freshness' => 4,
        ]);

        $this->actingAs($this->student)
            ->postJson(route('student.weekly-checkins.store'), [
                'interference' => '0',
                'otc_use' => 'Rutin',
                'otc_improved' => 'Belum',
                'phq2' => 3,
                'gad2' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('evaluation.rules_triggered.0', 'M-W2')
            ->assertJsonPath('evaluation.counseling_referral', true);

        $this->assertDatabaseHas('weekly_checkins', [
            'user_id' => $this->student->id,
        ]);
        $this->assertSame(
            '2026-12-14',
            WeeklyCheckin::where('user_id', $this->student->id)
                ->firstOrFail()
                ->week_start
                ->toDateString()
        );
        $this->assertSame('PERLU_PERHATIAN', CdsEvaluation::where('user_id', $this->student->id)->firstOrFail()->final_level);

        Carbon::setTestNow();
    }

    public function test_monthly_weight_drop_triggers_rf_05_and_is_not_exposed_as_bmi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 12:00:00'));

        $this->actingAs($this->student)
            ->postJson(route('student.body-weights.store'), [
                'weight_kg' => 70,
                'recorded_on' => '2026-06-18',
            ])
            ->assertOk();

        $this->actingAs($this->student)
            ->postJson(route('student.body-weights.store'), [
                'weight_kg' => 66,
                'recorded_on' => '2026-12-15',
            ])
            ->assertOk()
            ->assertJsonPath('safety.triggered', true)
            ->assertJsonPath('safety.red_flags.0', 'RF-05')
            ->assertJsonMissing(['bmi']);

        $this->assertSame(
            '66.00',
            BodyWeight::where('user_id', $this->student->id)
                ->whereDate('recorded_on', '2026-12-15')
                ->value('weight_kg')
        );

        Carbon::setTestNow();
    }
}
