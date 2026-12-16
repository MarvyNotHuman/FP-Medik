<?php

namespace Tests\Unit;

use App\Models\Doctor;
use App\Services\TicketLifecycleService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class TicketLifecycleServiceTest extends TestCase
{
    public function test_offline_ticket_expiry_uses_the_next_scheduled_practice_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00'));

        $doctor = new Doctor([
            'practice_schedule' => json_encode([
                'Senin' => '08:00 - 15:00',
                'Selasa' => '09:00 - 16:00',
                'Rabu' => 'Libur',
                'Kamis' => 'Libur',
                'Jumat' => 'Libur',
                'Sabtu' => 'Libur',
                'Minggu' => 'Libur',
            ], JSON_THROW_ON_ERROR),
            'is_online' => false,
        ]);

        $expiry = (new TicketLifecycleService)->computeExpiryForDoctor($doctor);

        $this->assertSame('2026-12-15 09:00:00', $expiry->format('Y-m-d H:i:s'));

        Carbon::setTestNow();
    }

    public function test_offline_ticket_expiry_understands_the_admin_schedule_text_format(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00'));

        $doctor = new Doctor([
            'practice_schedule' => 'Senin - Jumat, 08:00 - 15:00 WIB',
            'is_online' => false,
        ]);

        $expiry = (new TicketLifecycleService)->computeExpiryForDoctor($doctor);

        $this->assertSame('2026-12-15 08:00:00', $expiry->format('Y-m-d H:i:s'));

        Carbon::setTestNow();
    }
}
