<?php

namespace Database\Seeders;

use App\Models\AlertState;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\WeeklyCheckin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Akun demo presentasi: punya riwayat, tetapi catatan HARI INI masih kosong.
 * Jalankan ulang untuk mereset akun ini setelah latihan.
 */
class PresentationDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data may only be seeded outside production.');
        }

        $student = User::updateOrCreate(
            ['email' => 'demo.live@student.ac.id'],
            [
                'name' => 'Rina Demo',
                'nim' => 'DEMO-CW-LIVE',
                'password' => Hash::make('password'),
                'role' => 'student',
                'verification_status' => 'verified',
            ]
        );

        // Akun berumur 8 hari agar kartu check-in mingguan muncul.
        $student->forceFill(['created_at' => now()->subDays(8)])->save();

        // Reset sisa latihan (hanya akun demo ini).
        ConsultTicket::where('student_id', $student->id)->delete();
        HabitLog::where('user_id', $student->id)->delete();
        AlertState::where('user_id', $student->id)->delete();
        WeeklyCheckin::where('user_id', $student->id)->delete();
        DB::table('complaint_episodes')->where('user_id', $student->id)->delete();

        UserProfile::updateOrCreate(
            ['user_id' => $student->id],
            [
                'p1_gastric_history' => 'Ya',
                'p2_smoking' => 'Tidak',
                'p3_nsaid_usage' => 'Tidak',
                'p5_ulcer_history' => 'Tidak',
                'p6_corticosteroid_usage' => 'Tidak',
                'p7_alcohol_usage' => 'Tidak',
                'consent_at' => now()->subDays(8),
            ]
        );

        // Riwayat H-4 s.d. H-1; H-1 sengaja kurang tidur agar beruntun 2 hari.
        foreach ([4 => 7.0, 3 => 7.0, 2 => 7.0, 1 => 5.0] as $daysAgo => $sleep) {
            HabitLog::create([
                'user_id' => $student->id,
                'date' => today()->subDays($daysAgo)->toDateString(),
                'sleep_hours' => $sleep,
                'meal_freq' => 3,
                'food_categories' => ['Netral'],
                'late_eating_hours' => 3,
                'stress_level' => 2,
                'complaints' => ['tidak_ada'],
                'freshness' => 4,
            ]);
        }
    }
}
