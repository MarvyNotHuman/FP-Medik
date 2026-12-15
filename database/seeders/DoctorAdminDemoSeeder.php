<?php

namespace Database\Seeders;

use App\Models\CdsEvaluation;
use App\Models\ChatMessage;
use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\HabitLog;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DoctorAdminDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin & Dokter
        User::updateOrCreate(
            ['email' => 'admin@campuswell.ac.id'],
            [
                'name' => 'Admin Klinik Kampus',
                'nim' => null,
                'password' => Hash::make('password'),
                'role' => 'admin',
                'verification_status' => 'verified',
            ]
        );

        $doctorUser = User::updateOrCreate(
            ['email' => 'dr.sarah@campuswell.ac.id'],
            [
                'name' => 'dr. Sarah Wijaya',
                'nim' => null,
                'password' => Hash::make('password'),
                'role' => 'doctor',
                'verification_status' => 'verified',
            ]
        );

        Doctor::updateOrCreate(
            ['user_id' => $doctorUser->id],
            [
                'specialization' => 'Dokter Umum Klinik Kampus',
                'sip_number' => 'SIP-2026-001',
                'practice_schedule' => json_encode([
                    'Senin' => '08:00 - 15:00',
                    'Selasa' => '08:00 - 15:00',
                    'Rabu' => '08:00 - 15:00',
                    'Kamis' => '08:00 - 15:00',
                    'Jumat' => '08:00 - 14:00',
                    'Sabtu' => 'Libur',
                    'Minggu' => 'Libur',
                ]),
                'is_online' => true,
            ]
        );

        // 2. Mahasiswa 1: Risiko Lambung + Tanda Bahaya SEGERA (Tiket Requested)
        $studentRisk = User::updateOrCreate(
            ['email' => 'budi.santoso@mhs.ac.id'],
            [
                'name' => 'Budi Santoso',
                'nim' => 'H1D025001',
                'password' => Hash::make('password'),
                'role' => 'student',
                'verification_status' => 'verified',
            ]
        );

        UserProfile::updateOrCreate(
            ['user_id' => $studentRisk->id],
            [
                'p1_gastric_history' => 'Ya',
                'p2_smoking' => 'Tidak',
                'p3_nsaid_usage' => 'Kadang',
                'p5_ulcer_history' => 'Tidak',
                'p6_corticosteroid_usage' => 'Tidak',
                'p7_alcohol_usage' => 'Tidak',
                'consent_at' => now()->subDays(7),
            ]
        );

        $latestEval1 = null;
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $isToday = $i === 0;

            $log = HabitLog::updateOrCreate(
                ['user_id' => $studentRisk->id, 'date' => $date],
                [
                    'sleep_hours' => $isToday ? 4.5 : 6.0,
                    'meal_freq' => $isToday ? 1 : 2,
                    'food_categories' => $isToday ? ['Pedas', 'High-Caffeine'] : ['Netral'],
                    'late_eating_hours' => $isToday ? 1 : 3,
                    'stress_level' => $isToday ? 4 : 3,
                    'complaints' => $isToday ? ['perih', 'heartburn', 'lelah'] : ['tidak_ada'],
                    'freshness' => $isToday ? 2 : 3,
                    'severity' => $isToday ? 4 : null,
                    'daily_flags' => $isToday ? ['sarapan_terlewat', 'rebahan'] : [],
                    'complaint_detail' => $isToday ? ['lokasi' => 'Ulu hati', 'waktu' => 'Sesudah makan', 'muntah' => 'berulang'] : [],
                    'red_flags' => $isToday ? ['RF-04'] : [],
                ]
            );

            $eval = CdsEvaluation::updateOrCreate(
                ['habit_log_id' => $log->id],
                [
                    'user_id' => $studentRisk->id,
                    'date' => $date,
                    'final_level' => $isToday ? 'PERLU_PERHATIAN' : 'PERHATIAN_MANDIRI',
                    'fatigue_score' => $isToday ? 5 : 2,
                    'fatigue_level' => $isToday ? 'PERLU_PERHATIAN' : 'PERHATIAN_MANDIRI',
                    'gastric_score' => $isToday ? 8 : 3,
                    'gastric_level' => $isToday ? 'PERLU_PERHATIAN' : 'PERHATIAN_MANDIRI',
                    'alerts' => $isToday ? [
                        [
                            'type' => 'GASTRIC',
                            'title' => 'Risiko Gangguan Asam Lambung / Maag',
                            'score' => 8,
                            'rule_ids' => ['M-02', 'M-K1'],
                            'reasons' => ['Keluhan perih & heartburn keparahan 4 disertai pemicu pedas/kafein dan makan dekat jam tidur'],
                        ],
                    ] : [],
                    'rule_ids' => $isToday ? ['F-02', 'M-02', 'M-K1'] : ['F-01'],
                    'reasons' => $isToday ? ['Keluhan perih & heartburn keparahan 4 disertai pemicu pedas/kafein', 'Kurang tidur beruntun dan stres tinggi'] : ['Durasi tidur kurang dari 6 jam'],
                    'safety' => $isToday ? ['triggered' => true, 'urgency' => 'SEGERA', 'red_flags' => ['RF-04 (Muntah berulang)']] : ['triggered' => false, 'urgency' => null, 'red_flags' => []],
                    'ui' => ['toast' => false, 'card' => ! $isToday, 'modal' => $isToday ? ['GASTRIC'] : [], 'banner' => [], 'safety_screen' => $isToday],
                    'acute_hint' => false,
                    'rules_version' => '2.2.0',
                    'cooldown_suppressed' => false,
                ]
            );

            if ($isToday) {
                $latestEval1 = $eval;
            }
        }

        ConsultTicket::updateOrCreate(
            ['ticket_number' => 'TKT-20261213-001'],
            [
                'student_id' => $studentRisk->id,
                'doctor_id' => $doctorUser->id,
                'evaluation_id' => $latestEval1?->id,
                'source' => 'alert',
                'status' => 'requested',
                'consent_share_data' => true,
                'consent_share_profile' => true,
                'requested_at' => now()->subMinutes(8),
                'expired_at' => now()->addMinutes(22),
            ]
        );

        // 3. Mahasiswa 2: Sesi Konsultasi Active untuk uji Ruang Chat 3 Kolom
        $studentActive = User::updateOrCreate(
            ['email' => 'siti.aminah@mhs.ac.id'],
            [
                'name' => 'Siti Aminah',
                'nim' => 'H1D025002',
                'password' => Hash::make('password'),
                'role' => 'student',
                'verification_status' => 'verified',
            ]
        );

        $activeTicket = ConsultTicket::updateOrCreate(
            ['ticket_number' => 'TKT-20261213-002'],
            [
                'student_id' => $studentActive->id,
                'doctor_id' => $doctorUser->id,
                'evaluation_id' => null,
                'source' => 'menu',
                'status' => 'active',
                'consent_share_data' => true,
                'consent_share_profile' => false,
                'requested_at' => now()->subMinutes(25),
                'accepted_at' => now()->subMinutes(20),
            ]
        );

        if ($activeTicket->messages()->count() === 0) {
            ChatMessage::create([
                'ticket_id' => $activeTicket->id,
                'sender_id' => $studentActive->id,
                'message' => 'Selamat pagi Dok, akhir-akhir ini perut saya sering perih setiap telat makan siang karena jadwal praktikum.',
                'is_read' => false,
                'created_at' => now()->subMinutes(18),
            ]);
        }

        // 4. Mahasiswa 3: Menunggu Verifikasi NIM (untuk uji Admin AD-01 & AD-02)
        User::updateOrCreate(
            ['email' => 'andi.pratama@mhs.ac.id'],
            [
                'name' => 'Andi Pratama',
                'nim' => 'H1D025099',
                'password' => Hash::make('password'),
                'role' => 'student',
                'verification_status' => 'pending',
            ]
        );
    }
}
