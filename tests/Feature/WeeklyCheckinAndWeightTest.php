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

    public function test_new_student_does_not_see_weekly_checkin_card_until_seven_days_after_registration(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->student->forceFill(['created_at' => Carbon::now()->subDay()])->save();

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertDontSee('Check-in mingguan');
    }

    public function test_weekly_checkin_card_is_hidden_before_seven_days_since_last_submission(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->createWeeklyCheckinAt(Carbon::now()->subDays(6));

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertDontSee('Check-in mingguan');
    }

    public function test_weekly_checkin_card_is_shown_after_seven_days_since_last_submission(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->createWeeklyCheckinAt(Carbon::now()->subDays(7));

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Check-in mingguan');
    }

    public function test_new_student_does_not_see_body_weight_card_until_seven_days_after_registration(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->student->forceFill(['created_at' => Carbon::now()->subDays(6)])->save();

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertDontSee('Berat badan mingguan');
    }

    public function test_first_body_weight_card_is_shown_after_seven_days_since_registration(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->student->forceFill(['created_at' => Carbon::now()->subDays(7)])->save();

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Berat badan mingguan');
    }

    public function test_body_weight_card_is_hidden_before_seven_days_since_last_submission(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->createBodyWeightAt(
            Carbon::now()->subDays(6),
            Carbon::today()->subDays(30)->toDateString()
        );

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertDontSee('Berat badan mingguan');
    }

    public function test_body_weight_card_is_shown_after_seven_days_since_last_submission(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00:00'));
        $this->createBodyWeightAt(
            Carbon::now()->subDays(7),
            Carbon::today()->subDays(30)->toDateString()
        );

        $this->actingAs($this->student)
            ->get(route('student.home'))
            ->assertOk()
            ->assertSee('Berat badan mingguan');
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

    public function test_weight_drop_triggers_rf_05_and_is_not_exposed_as_bmi(): void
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

    private function createWeeklyCheckinAt(Carbon $submittedAt): void
    {
        $weeklyCheckin = WeeklyCheckin::create([
            'user_id' => $this->student->id,
            'week_start' => Carbon::today()->startOfWeek(Carbon::MONDAY)->subWeek()->toDateString(),
            'interference' => '0',
            'otc_use' => 'Tidak',
            'phq2' => 0,
            'gad2' => 0,
        ]);
        $weeklyCheckin->forceFill([
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt,
        ])->save();
    }

    private function createBodyWeightAt(Carbon $submittedAt, string $recordedOn): void
    {
        $bodyWeight = BodyWeight::create([
            'user_id' => $this->student->id,
            'recorded_on' => $recordedOn,
            'weight_kg' => 65,
        ]);
        $bodyWeight->forceFill([
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt,
        ])->save();
    }
}
