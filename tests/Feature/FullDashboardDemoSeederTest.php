<?php

namespace Tests\Feature;

use Database\Seeders\FullDashboardDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullDashboardDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_dashboard_demo_seeder_populates_the_current_schema_and_is_repeatable(): void
    {
        $this->seed(FullDashboardDemoSeeder::class);
        $this->seed(FullDashboardDemoSeeder::class);

        $this->assertDatabaseCount('users', 12);
        $this->assertDatabaseCount('doctors', 2);
        $this->assertDatabaseCount('habit_logs', 60);
        $this->assertDatabaseCount('cds_evaluations', 9);
        $this->assertDatabaseCount('consult_tickets', 7);
        $this->assertDatabaseCount('medical_records', 2);
        $this->assertDatabaseCount('cds_cases', 2);
        $this->assertDatabaseCount('app_notifications', 1);
    }
}
