<?php

namespace Tests\Feature;

use App\Models\CdsEvaluation;
use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\HabitLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPhaseCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_can_be_rendered(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Admin');
    }

    public function test_admin_cds_rules_page_lists_all_configured_safety_flags(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.cds-rules', ['tab' => 'safety']))
            ->assertOk()
            ->assertSee('RF-01')
            ->assertSee('RF-08')
            ->assertSee('3 hari')
            ->assertSee('7 hari')
            ->assertDontSee('24 jam');
    }

    public function test_admin_bulk_approval_does_not_verify_a_pending_doctor(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.bulk-approve'), [
                'user_ids' => [$doctor->id],
            ])
            ->assertRedirect();

        $this->assertSame('pending', $doctor->fresh()->verification_status);

        $this->actingAs($admin)
            ->post(route('admin.users.approve', $doctor))
            ->assertRedirect();

        $this->assertSame('pending', $doctor->fresh()->verification_status);
    }

    public function test_admin_expiring_tickets_uses_the_shared_lifecycle_and_notifies_students(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
        ]);
        $doctor = User::factory()->create([
            'role' => 'doctor',
            'verification_status' => 'verified',
        ]);
        Doctor::create([
            'user_id' => $doctor->id,
            'specialization' => 'Dokter Umum',
        ]);
        $ticket = ConsultTicket::create([
            'ticket_number' => 'TKT-ADMIN-EXPIRE',
            'student_id' => $student->id,
            'doctor_id' => $doctor->id,
            'source' => 'menu',
            'status' => 'requested',
            'consent_share_data' => true,
            'requested_at' => now()->subHour(),
            'expired_at' => now()->subMinute(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.system.expire-tickets'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('expired', $ticket->fresh()->status);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $student->id,
            'type' => 'ticket_expired',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $student->id,
            'action' => 'TICKET_EXPIRED',
            'object_id' => $ticket->id,
        ]);
    }

    public function test_audit_csv_neutralizes_formula_injection_from_user_data(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'verification_status' => 'verified',
        ]);
        $student = User::factory()->create([
            'role' => 'student',
            'verification_status' => 'verified',
            'nim' => '=HYPERLINK("https://example.test")',
        ]);
        $log = HabitLog::create([
            'user_id' => $student->id,
            'date' => Carbon::today(),
            'sleep_hours' => 7,
            'meal_freq' => 3,
            'food_categories' => ['Netral'],
            'late_eating_hours' => 3,
            'stress_level' => 2,
            'complaints' => ['tidak_ada'],
            'freshness' => 4,
        ]);
        CdsEvaluation::create([
            'habit_log_id' => $log->id,
            'user_id' => $student->id,
            'date' => Carbon::today(),
            'final_level' => 'PERLU_PERHATIAN',
            'fatigue_score' => 4,
            'fatigue_level' => 'PERLU_PERHATIAN',
            'gastric_score' => 0,
            'gastric_level' => 'NORMAL',
            'safety' => ['triggered' => false, 'urgency' => null, 'red_flags' => []],
            'rules_version' => '2.2.0',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.audit-log.export'));

        $response->assertOk();
        $this->assertStringContainsString("'=HYPERLINK", $response->streamedContent());
        $this->assertStringNotContainsString(',"=HYPERLINK', $response->streamedContent());
    }
}
