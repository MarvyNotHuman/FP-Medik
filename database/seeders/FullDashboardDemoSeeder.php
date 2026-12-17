<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class FullDashboardDemoSeeder extends Seeder
{
    /**
     * Sesuaikan konstanta ini jika enum di migration lokalmu memakai nama berbeda
     * (cek badge-status.blade.php atau migration consult_tickets & cds_evaluations).
     */
    private const LEVEL_NORMAL = 'normal';
    private const LEVEL_SELF   = 'self';
    private const LEVEL_RISK   = 'risk';

    private const TICKET_REQUESTED = 'requested';
    private const TICKET_ACTIVE    = 'active';
    private const TICKET_CLOSED    = 'closed';

    private array $columnCache = [];

    public function run(): void
    {
        $now = now();

        DB::transaction(function () use ($now) {
            // =========================================================
            // 1. VERSI KONFIGURASI CDS
            // =========================================================
            if (Schema::hasTable('cds_config_versions')) {
                $exists = DB::table('cds_config_versions')->where('version', '2.2.0')->exists();
                if (! $exists) {
                    DB::table('cds_config_versions')->insert($this->filterCols('cds_config_versions', [
                        'version'     => '2.2.0',
                        'is_active'   => true,
                        'description' => 'Aturan deterministik Kelelahan (F) & Lambung (M) dengan Red Flag Safety Net dan cooldown 24 jam.',
                        'created_at'  => $now->copy()->subDays(30)->toDateTimeString(),
                        'updated_at'  => $now->copy()->subDays(30)->toDateTimeString(),
                    ]));
                }
            }

            // =========================================================
            // 2. AKUN STAF (ADMIN & 2 DOKTER)
            // =========================================================
            $adminId = $this->upsertUser([
                'name'                => 'Admin CampusWell',
                'email'               => 'admin@campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'admin',
                'nim'                 => null,
                'verification_status' => 'verified',
                'created_at'          => $now->copy()->subDays(60)->toDateTimeString(),
            ]);

            $drSarahId = $this->upsertUser([
                'name'                => 'dr. Sarah Wijaya',
                'email'               => 'dr.sarah@campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'doctor',
                'nim'                 => null,
                'verification_status' => 'verified',
                'created_at'          => $now->copy()->subDays(55)->toDateTimeString(),
            ]);
            $this->upsertDoctorProfile($drSarahId, [
                'specialization'    => 'Dokter Umum Klinik',
                'sip_number'        => 'SIP-3302-2024-001',
                'practice_schedule' => 'Senin - Jumat, 08:00 - 15:00',
                'is_online'         => true,
            ]);

            $drAhmadId = $this->upsertUser([
                'name'                => 'dr. Ahmad Fauzi',
                'email'               => 'dr.ahmad@campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'doctor',
                'nim'                 => null,
                'verification_status' => 'verified',
                'created_at'          => $now->copy()->subDays(20)->toDateTimeString(),
            ]);
            $this->upsertDoctorProfile($drAhmadId, [
                'specialization'    => 'Dokter Umum & Kesehatan Mahasiswa',
                'sip_number'        => 'SIP-3302-2025-002',
                'practice_schedule' => 'Selasa - Kamis, 13:00 - 17:00',
                'is_online'         => false,
            ]);

            // =========================================================
            // 3. AKUN MAHASISWA (BERBAGAI STATUS VERIFIKASI & KASUS)
            // =========================================================
            $budiId = $this->upsertUser([
                'name'                => 'Budi Santoso',
                'email'               => 'budi.santoso@mhs.campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'student',
                'nim'                 => 'H1D025001',
                'verification_status' => 'verified',
                'created_at'          => $now->copy()->subDays(35)->toDateTimeString(),
            ]);

            $sitiId = $this->upsertUser([
                'name'                => 'Siti Rahma',
                'email'               => 'siti.rahma@mhs.campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'student',
                'nim'                 => 'H1D025002',
                'verification_status' => 'verified',
                'created_at'          => $now->copy()->subDays(28)->toDateTimeString(),
            ]);

            $dimasId = $this->upsertUser([
                'name'                => 'Dimas Pratama',
                'email'               => 'dimas.pratama@mhs.campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'student',
                'nim'                 => 'H1D025003',
                'verification_status' => 'verified',
                'created_at'          => $now->copy()->subDays(25)->toDateTimeString(),
            ]);

            $alyaId = $this->upsertUser([
                'name'                => 'Alya Putri',
                'email'               => 'alya.putri@mhs.campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'student',
                'nim'                 => 'H1D025004',
                'verification_status' => 'verified',
                'created_at'          => $now->copy()->subDays(40)->toDateTimeString(),
            ]);

            $rakaId = $this->upsertUser([
                'name'                => 'Raka Mahendra',
                'email'               => 'raka.mahendra@mhs.campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'student',
                'nim'                 => 'H1D025005',
                'verification_status' => 'verified',
                'created_at'          => $now->copy()->subDays(18)->toDateTimeString(),
            ]);

            // 3 mahasiswa PENDING (untuk uji Setujui Satuan, Massal, & Tolak)
            $nabilaId = $this->upsertUser([
                'name'                => 'Nabila Azzahra',
                'email'               => 'nabila.azzahra@mhs.campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'student',
                'nim'                 => 'H1D025010',
                'verification_status' => 'pending',
                'created_at'          => $now->copy()->subDays(2)->toDateTimeString(),
            ]);

            $this->upsertUser([
                'name'                => 'Fajar Nugroho',
                'email'               => 'fajar.nugroho@mhs.campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'student',
                'nim'                 => 'H1D025011',
                'verification_status' => 'pending',
                'created_at'          => $now->copy()->subDay()->toDateTimeString(),
            ]);

            $this->upsertUser([
                'name'                => 'Kevin Sanjaya',
                'email'               => 'kevin.sanjaya@mhs.campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'student',
                'nim'                 => 'H1D025012',
                'verification_status' => 'pending',
                'created_at'          => $now->copy()->subHours(5)->toDateTimeString(),
            ]);

            // 1 mahasiswa REJECTED (untuk uji filter Ditolak / Nonaktif)
            $rejectedId = $this->upsertUser([
                'name'                => 'Akun Tidak Valid',
                'email'               => 'invalid.nim@mhs.campuswell.ac.id',
                'password'            => Hash::make('password'),
                'role'                => 'student',
                'nim'                 => 'H1D999999',
                'verification_status' => 'rejected',
                'created_at'          => $now->copy()->subDays(6)->toDateTimeString(),
            ]);

            // =========================================================
            // 4. LOG KEBIASAAN (HABIT LOGS) - 7 HARI S/D 30 HARI
            // =========================================================
            // Budi: tren memburuk (begadang + makan telat + stres tinggi)
            $budiPattern = [
                13 => [6.5, 3, 2], 12 => [6.0, 2, 3], 11 => [6.0, 2, 3],
                10 => [5.5, 2, 3],  9 => [5.5, 2, 4],  8 => [5.0, 2, 4],
                 6 => [5.0, 2, 4],  5 => [4.5, 1, 4],  4 => [4.5, 2, 4],
                 3 => [4.0, 1, 5],  2 => [4.0, 1, 5],  1 => [4.0, 1, 5],
                 0 => [3.5, 1, 5],
            ];
            $budiLogs = [];
            foreach ($budiPattern as $daysAgo => [$sleep, $meal, $stress]) {
                $budiLogs[$daysAgo] = $this->createHabitLog($budiId, $daysAgo, $sleep, $meal, $stress);
            }

            // Siti: gejala asam lambung berat
            $sitiLogs = [];
            foreach ([6 => [6.0, 2, 3], 5 => [5.5, 2, 3], 4 => [5.0, 1, 4], 3 => [5.0, 1, 4], 2 => [4.5, 1, 4], 1 => [4.5, 1, 5], 0 => [4.0, 1, 5]] as $d => [$s, $m, $st]) {
                $sitiLogs[$d] = $this->createHabitLog($sitiId, $d, $s, $m, $st);
            }

            // Dimas: pola begadang beruntun
            $dimasLogs = [];
            foreach ([6 => [5.0, 2, 3], 5 => [4.5, 2, 3], 4 => [4.5, 2, 4], 3 => [4.5, 2, 4], 2 => [5.0, 2, 4], 1 => [4.0, 2, 4], 0 => [4.0, 2, 5]] as $d => [$s, $m, $st]) {
                $dimasLogs[$d] = $this->createHabitLog($dimasId, $d, $s, $m, $st);
            }

            // Alya: pola sehat stabil 30 hari (untuk kontras grafik 30 hari)
            $alyaLogs = [];
            for ($d = 29; $d >= 0; $d--) {
                $sleep  = ($d % 5 === 0) ? 6.5 : 7.5;
                $meal   = ($d % 7 === 0) ? 2 : 3;
                $stress = ($d % 6 === 0) ? 2 : 1;
                $alyaLogs[$d] = $this->createHabitLog($alyaId, $d, $sleep, $meal, $stress);
            }

            // Raka: gangguan makan ringan
            $rakaLog0 = $this->createHabitLog($rakaId, 0, 6.0, 1, 3);
            $this->createHabitLog($rakaId, 1, 6.5, 2, 3);
            $this->createHabitLog($rakaId, 2, 6.0, 2, 2);

            // =========================================================
            // 5. EVALUASI CDS (VARIASI LEVEL, RED FLAG, & COOLDOWN)
            // =========================================================
            // Budi (risiko tinggi aktif hari ini)
            $evalBudiToday = $this->createEvaluation($budiId, $budiLogs[0], 0, [
                'rule_ids'            => ['F-02', 'M-02', 'M-K1'],
                'fatigue_score'       => 5,
                'gastric_score'       => 6,
                'final_level'         => self::LEVEL_RISK,
                'safety'              => ['triggered' => false, 'urgency' => null, 'codes' => []],
                'cooldown_suppressed' => false,
            ]);

            // Budi (2 hari lalu - ditekan mekanisme anti alert-fatigue)
            $this->createEvaluation($budiId, $budiLogs[2], 2, [
                'rule_ids'            => ['F-02', 'M-01'],
                'fatigue_score'       => 4,
                'gastric_score'       => 3,
                'final_level'         => self::LEVEL_RISK,
                'safety'              => ['triggered' => false, 'urgency' => null, 'codes' => []],
                'cooldown_suppressed' => true,
            ]);

            // Budi (12 hari lalu - riwayat lama untuk tiket selesai)
            $evalBudiOld = $this->createEvaluation($budiId, $budiLogs[12], 12, [
                'rule_ids'            => ['M-01', 'F-01'],
                'fatigue_score'       => 2,
                'gastric_score'       => 2,
                'final_level'         => self::LEVEL_SELF,
                'safety'              => ['triggered' => false, 'urgency' => null, 'codes' => []],
                'cooldown_suppressed' => false,
            ]);

            // Siti (RED FLAG URGENT - prioritas teratas!)
            $evalSitiUrgent = $this->createEvaluation($sitiId, $sitiLogs[0], 0, [
                'rule_ids'            => ['M-02', 'RF-02'],
                'fatigue_score'       => 3,
                'gastric_score'       => 7,
                'final_level'         => self::LEVEL_RISK,
                'safety'              => [
                    'triggered' => true,
                    'urgency'   => 'URGENT',
                    'codes'     => ['RF-02'],
                    'message'   => 'Nyeri ulu hati/dada sangat berat disertai sesak napas.',
                ],
                'cooldown_suppressed' => false,
            ]);

            // Dimas (RED FLAG SEGERA - begadang beruntun + lemas)
            $evalDimasSegera = $this->createEvaluation($dimasId, $dimasLogs[0], 0, [
                'rule_ids'            => ['F-01', 'F-K1', 'RF-05'],
                'fatigue_score'       => 5,
                'gastric_score'       => 1,
                'final_level'         => self::LEVEL_RISK,
                'safety'              => [
                    'triggered' => true,
                    'urgency'   => 'SEGERA',
                    'codes'     => ['RF-05'],
                    'message'   => 'Lemas berat berkepanjangan dan pola tidur < 5 jam beruntun.',
                ],
                'cooldown_suppressed' => false,
            ]);

            // Dimas (1 hari lalu - cooldown aktif)
            $this->createEvaluation($dimasId, $dimasLogs[1], 1, [
                'rule_ids'            => ['F-01'],
                'fatigue_score'       => 2,
                'gastric_score'       => 1,
                'final_level'         => self::LEVEL_SELF,
                'safety'              => ['triggered' => false, 'urgency' => null, 'codes' => []],
                'cooldown_suppressed' => true,
            ]);

            // Alya (normal hari ini & 3 hari lalu - untuk proporsi grafik admin)
            $evalAlyaToday = $this->createEvaluation($alyaId, $alyaLogs[0], 0, [
                'rule_ids'            => [],
                'fatigue_score'       => 0,
                'gastric_score'       => 0,
                'final_level'         => self::LEVEL_NORMAL,
                'safety'              => ['triggered' => false, 'urgency' => null, 'codes' => []],
                'cooldown_suppressed' => false,
            ]);
            $this->createEvaluation($alyaId, $alyaLogs[3], 3, [
                'rule_ids'            => [],
                'fatigue_score'       => 0,
                'gastric_score'       => 0,
                'final_level'         => self::LEVEL_NORMAL,
                'safety'              => ['triggered' => false, 'urgency' => null, 'codes' => []],
                'cooldown_suppressed' => false,
            ]);

            // Raka (perhatian mandiri)
            $evalRakaToday = $this->createEvaluation($rakaId, $rakaLog0, 0, [
                'rule_ids'            => ['M-01'],
                'fatigue_score'       => 1,
                'gastric_score'       => 2,
                'final_level'         => self::LEVEL_SELF,
                'safety'              => ['triggered' => false, 'urgency' => null, 'codes' => []],
                'cooldown_suppressed' => false,
            ]);

            // =========================================================
            // 6. TIKET KONSULTASI (MENCANGKUP SEMUA STATUS & CONSENT)
            // =========================================================
            // A. Antrean #1: Siti (REQUESTED + Red Flag URGENT + Consent Penuh)
            $tktSiti = $this->upsertTicket('TKT-DEMO-001', [
                'student_id'      => $sitiId,
                'doctor_id'       => $drSarahId,
                'evaluation_id'   => $evalSitiUrgent,
                'status'          => self::TICKET_REQUESTED,
                'data_consent'    => true,
                'profile_consent' => true,
                'expired_at'      => $now->copy()->addMinutes(22)->toDateTimeString(),
                'created_at'      => $now->copy()->subMinutes(8)->toDateTimeString(),
            ]);

            // B. Antrean #2: Dimas (REQUESTED + Red Flag SEGERA + Tanpa Izin Profil)
            $this->upsertTicket('TKT-DEMO-002', [
                'student_id'      => $dimasId,
                'doctor_id'       => $drSarahId,
                'evaluation_id'   => $evalDimasSegera,
                'status'          => self::TICKET_REQUESTED,
                'data_consent'    => true,
                'profile_consent' => false,
                'expired_at'      => $now->copy()->addMinutes(12)->toDateTimeString(),
                'created_at'      => $now->copy()->subMinutes(18)->toDateTimeString(),
            ]);

            // C. Antrean #3: Raka (REQUESTED + LEWAT SLA 30 MENIT -> untuk uji Admin Sistem!)
            $this->upsertTicket('TKT-DEMO-003', [
                'student_id'      => $rakaId,
                'doctor_id'       => $drSarahId,
                'evaluation_id'   => $evalRakaToday,
                'status'          => self::TICKET_REQUESTED,
                'data_consent'    => true,
                'profile_consent' => false,
                'expired_at'      => $now->copy()->subMinutes(45)->toDateTimeString(),
                'created_at'      => $now->copy()->subMinutes(75)->toDateTimeString(),
            ]);

            // D. Sesi Berlangsung #1: Budi (ACTIVE + Consent Lengkap + Chat + Riwayat Sebelumnya)
            $tktBudiActive = $this->upsertTicket('TKT-DEMO-004', [
                'student_id'      => $budiId,
                'doctor_id'       => $drSarahId,
                'evaluation_id'   => $evalBudiToday,
                'status'          => self::TICKET_ACTIVE,
                'data_consent'    => true,
                'profile_consent' => true,
                'expired_at'      => null,
                'accepted_at'     => $now->copy()->subMinutes(35)->toDateTimeString(),
                'created_at'      => $now->copy()->subMinutes(50)->toDateTimeString(),
            ]);
            $this->seedMessagesIfEmpty($tktBudiActive, [
                [$budiId, 'student', 'Selamat pagi Dok, perut saya perih sejak semalam dan badan terasa sangat lemas.', 34],
                [$drSarahId, 'doctor', 'Pagi Budi. Saya lihat dari log 7 hari terakhir jam tidur turun ke 3.5-4 jam dan makan hanya 1x sehari. Ada mual atau muntah?', 30],
                [$budiId, 'student', 'Ada mual ringan Dok, belum muntah. Dua hari ini saya begadang ngerjain laporan praktikum dan minum kopi.', 22],
                [$drSarahId, 'doctor', 'Baik, stop kopi dan makanan pedas dulu ya. Coba makan porsi kecil tapi sering hari ini sambil kita pantau.', 15],
            ]);

            // E. Sesi Berlangsung #2: Dimas (ACTIVE + Tanpa Izin Profil -> uji privasi!)
            $tktDimasActive = $this->upsertTicket('TKT-DEMO-005', [
                'student_id'      => $dimasId,
                'doctor_id'       => $drSarahId,
                'evaluation_id'   => $evalDimasSegera,
                'status'          => self::TICKET_ACTIVE,
                'data_consent'    => true,
                'profile_consent' => false,
                'expired_at'      => null,
                'accepted_at'     => $now->copy()->subMinutes(60)->toDateTimeString(),
                'created_at'      => $now->copy()->subMinutes(70)->toDateTimeString(),
            ]);
            $this->seedMessagesIfEmpty($tktDimasActive, [
                [$dimasId, 'student', 'Dok, kepala saya sering pusing saat bangun tidur minggu ini.', 55],
                [$drSarahId, 'doctor', 'Halo Dimas, apakah saat bangun langsung merasa berkunang-kunang dan sudah sarapan hari ini?', 48],
            ]);

            // F. Sesi Selesai HARI INI: Alya (CLOSED + Medical Record + Learning Flag)
            $tktAlyaClosed = $this->upsertTicket('TKT-DEMO-006', [
                'student_id'      => $alyaId,
                'doctor_id'       => $drSarahId,
                'evaluation_id'   => $evalAlyaToday,
                'status'          => self::TICKET_CLOSED,
                'data_consent'    => true,
                'profile_consent' => true,
                'accepted_at'     => $now->copy()->subHours(3)->toDateTimeString(),
                'closed_at'       => $now->copy()->subHours(2)->toDateTimeString(),
                'created_at'      => $now->copy()->subHours(4)->toDateTimeString(),
            ]);
            $this->seedMessagesIfEmpty($tktAlyaClosed, [
                [$alyaId, 'student', 'Dok, saya hanya ingin konsultasi singkat apakah pola tidur 7 jam saya sudah ideal menjelang UAS.', 220],
                [$drSarahId, 'doctor', 'Sudah sangat baik Alya, pertahankan jadwal tidur dan konsumsi air putih yang cukup ya.', 190],
            ]);
            $mrAlya = $this->upsertMedicalRecord($tktAlyaClosed, [
                'doctor_id'           => $drSarahId,
                'student_id'          => $alyaId,
                'clinical_notes'      => 'Kondisi umum baik, tidak ada keluhan dispepsia maupun kelelahan berat. Evaluasi CDS normal sesuai kondisi klinis.',
                'final_diagnosis'     => 'Kebugaran Baik / Edukasi Preventif',
                'recommendation_type' => 'Perawatan Mandiri',
                'follow_up_date'      => null,
                'learning_flag'       => true,
                'created_at'          => $now->copy()->subHours(2)->toDateTimeString(),
            ]);

            // G. Sesi Selesai 12 Hari Lalu: Budi (Riwayat Sebelumnya + Learning Flag)
            $tktBudiOld = $this->upsertTicket('TKT-DEMO-007', [
                'student_id'      => $budiId,
                'doctor_id'       => $drSarahId,
                'evaluation_id'   => $evalBudiOld,
                'status'          => self::TICKET_CLOSED,
                'data_consent'    => true,
                'profile_consent' => true,
                'accepted_at'     => $now->copy()->subDays(12)->toDateTimeString(),
                'closed_at'       => $now->copy()->subDays(12)->addHour()->toDateTimeString(),
                'created_at'      => $now->copy()->subDays(12)->subMinutes(15)->toDateTimeString(),
            ]);
            $mrBudi = $this->upsertMedicalRecord($tktBudiOld, [
                'doctor_id'           => $drSarahId,
                'student_id'          => $budiId,
                'clinical_notes'      => 'Dispepsia fungsional ringan dipicu telat makan dan kopi sore. Pasien dianjurkan mengatur ulang jadwal makan 3x/hari.',
                'final_diagnosis'     => 'Suspek Dispepsia Fungsional Ringan',
                'recommendation_type' => 'Kontrol Ulang Jika Memberat',
                'follow_up_date'      => $now->copy()->subDays(5)->toDateString(),
                'learning_flag'       => true,
                'created_at'          => $now->copy()->subDays(12)->addHour()->toDateTimeString(),
            ]);

            // =========================================================
            // 7. KASUS CBR (HANYA JIKA TABEL CBR TERSEDIA)
            // =========================================================
            $this->seedCbrIfTableExists([
                [
                    'medical_record_id' => $mrBudi,
                    'student_id'        => $budiId,
                    'doctor_id'         => $drSarahId,
                    'evaluation_id'     => $evalBudiOld,
                    'status'            => 'pending',
                    'features_snapshot' => json_encode(['sleep_hours' => 6.0, 'meal_freq' => 2, 'stress_level' => 3, 'fatigue_score' => 2, 'gastric_score' => 2]),
                    'label'             => 'Suspek Dispepsia Fungsional Ringan',
                    'created_at'        => $now->copy()->subDays(12)->addHour()->toDateTimeString(),
                ],
                [
                    'medical_record_id' => $mrAlya,
                    'student_id'        => $alyaId,
                    'doctor_id'         => $drSarahId,
                    'evaluation_id'     => $evalAlyaToday,
                    'status'            => 'approved',
                    'features_snapshot' => json_encode(['sleep_hours' => 7.5, 'meal_freq' => 3, 'stress_level' => 1, 'fatigue_score' => 0, 'gastric_score' => 0]),
                    'label'             => 'Normal / Edukasi Preventif',
                    'created_at'        => $now->copy()->subHours(2)->toDateTimeString(),
                ],
            ]);

            // =========================================================
            // 8. LOG AUDIT SISTEM (FORMAT RAPI UNTUK BADGE BAHASA INDONESIA)
            // =========================================================
            $auditEntries = [
                [
                    'actor_id'    => $drSarahId,
                    'action'      => 'DOCTOR_VIEWED_CONTEXT',
                    'object_type' => 'users',
                    'object_id'   => $budiId,
                    'details'     => ['student_nim' => 'H1D025001', 'data_consent' => true, 'profile_consent' => true],
                    'minutes_ago' => 32,
                ],
                [
                    'actor_id'    => $drSarahId,
                    'action'      => 'SAFETY_FLAG_TRIGGERED',
                    'object_type' => 'consult_tickets',
                    'object_id'   => $tktSiti,
                    'details'     => ['urgency' => 'URGENT', 'evaluation_id' => $evalSitiUrgent, 'student_nim' => 'H1D025002'],
                    'minutes_ago' => 8,
                ],
                [
                    'actor_id'    => $drSarahId,
                    'action'      => 'TICKET_ACCEPTED',
                    'object_type' => 'consult_tickets',
                    'object_id'   => $tktBudiActive,
                    'details'     => ['student_id' => $budiId, 'ticket_number' => 'TKT-DEMO-004'],
                    'minutes_ago' => 35,
                ],
                [
                    'actor_id'    => $drSarahId,
                    'action'      => 'SESSION_CLOSED',
                    'object_type' => 'medical_records',
                    'object_id'   => $mrAlya,
                    'details'     => [
                        'ticket_number'       => 'TKT-DEMO-006',
                        'student_nim'         => 'H1D025004',
                        'final_diagnosis'     => 'Kebugaran Baik / Edukasi Preventif',
                        'recommendation_type' => 'Perawatan Mandiri',
                        'learning_flag'       => true,
                    ],
                    'minutes_ago' => 120,
                ],
                [
                    'actor_id'    => $adminId,
                    'action'      => 'DOCTOR_CREATED',
                    'object_type' => 'users',
                    'object_id'   => $drAhmadId,
                    'details'     => [
                        'doctor_name'    => 'dr. Ahmad Fauzi',
                        'specialization' => 'Dokter Umum & Kesehatan Mahasiswa',
                    ],
                    'minutes_ago' => 600,
                ],
                [
                    'actor_id'    => $drAhmadId,
                    'action'      => 'DOCTOR_STATUS_CHANGED',
                    'object_type' => 'doctor_profiles',
                    'object_id'   => $drAhmadId,
                    'details'     => ['doctor_name' => 'dr. Ahmad Fauzi', 'is_online' => false],
                    'minutes_ago' => 420,
                ],
                [
                    'actor_id'    => $adminId,
                    'action'      => 'USER_REJECTED',
                    'object_type' => 'users',
                    'object_id'   => $rejectedId,
                    'details'     => [
                        'target_name' => 'Akun Tidak Valid',
                        'target_nim'  => 'H1D999999',
                        'reason'      => 'NIM tidak terdaftar pada database mahasiswa aktif.',
                    ],
                    'minutes_ago' => 1440,
                ],
                [
                    'actor_id'    => $adminId,
                    'action'      => 'CDS_AUDIT_EXPORTED',
                    'object_type' => 'cds_evaluations',
                    'object_id'   => null,
                    'details'     => ['exported_rows' => 9],
                    'minutes_ago' => 180,
                ],
            ];

            foreach ($auditEntries as $entry) {
                $this->createAuditLogOnce([
                    'actor_id'    => $entry['actor_id'],
                    'action'      => $entry['action'],
                    'object_type' => $entry['object_type'],
                    'object_id'   => $entry['object_id'],
                    'details'     => json_encode($entry['details'], JSON_UNESCAPED_UNICODE),
                    'ip_address'  => '127.0.0.1',
                    'created_at'  => $now->copy()->subMinutes($entry['minutes_ago'])->toDateTimeString(),
                ]);
            }

            // =========================================================
            // 9. NOTIFIKASI (HANYA JIKA TABEL app_notifications SUDAH ADA)
            // =========================================================
            if (Schema::hasTable('app_notifications')) {
                $notifExists = DB::table('app_notifications')->where('user_id', $budiId)->exists();
                if (! $notifExists) {
                    $notifBodyCol = $this->hasCol('app_notifications', 'message') ? 'message' : ($this->hasCol('app_notifications', 'body') ? 'body' : 'content');
                    DB::table('app_notifications')->insert($this->filterCols('app_notifications', [
                        'user_id'     => $budiId,
                        'title'       => 'Sesi Konsultasi Aktif',
                        $notifBodyCol => 'dr. Sarah Wijaya telah membalas pesan konsultasi kamu (TKT-DEMO-004).',
                        'type'        => 'consultation',
                        'read_at'     => null,
                        'created_at'  => $now->copy()->subMinutes(15)->toDateTimeString(),
                        'updated_at'  => $now->copy()->subMinutes(15)->toDateTimeString(),
                    ]));
                }
            }
        });

        $this->command?->info('FullDashboardDemoSeeder selesai! Akun demo siap dipakai (password akun baru: password).');
    }

    // ==================== HELPER METHODS ====================

    private function cols(string $table): array
    {
        return $this->columnCache[$table] ??= Schema::getColumnListing($table);
    }

    private function hasCol(string $table, string $column): bool
    {
        return in_array($column, $this->cols($table), true);
    }

    private function filterCols(string $table, array $data): array
    {
        return array_intersect_key($data, array_flip($this->cols($table)));
    }

    private function upsertUser(array $data): int
    {
        $existing = DB::table('users')->where('email', $data['email'])->first();
        if ($existing) {
            return (int) $existing->id;
        }

        $data['email_verified_at'] = $data['created_at'] ?? now()->toDateTimeString();
        $data['updated_at'] = now()->toDateTimeString();

        return (int) DB::table('users')->insertGetId($this->filterCols('users', $data));
    }

    private function upsertDoctorProfile(int $userId, array $data): void
    {
        if (! Schema::hasTable('doctor_profiles')) {
            return;
        }

        $existing = DB::table('doctor_profiles')->where('user_id', $userId)->first();
        if ($existing) {
            return;
        }

        $payload = array_merge($data, [
            'user_id'    => $userId,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        DB::table('doctor_profiles')->insert($this->filterCols('doctor_profiles', $payload));
    }

    private function createHabitLog(int $userId, int $daysAgo, float $sleep, int $meal, int $stress): int
    {
        $dt = now()->subDays($daysAgo)->setTime(8, 30, 0);
        $query = DB::table('habit_logs')->where('user_id', $userId);

        if ($this->hasCol('habit_logs', 'log_date')) {
            $query->where('log_date', $dt->toDateString());
        } else {
            $query->whereDate('created_at', $dt->toDateString());
        }

        $existing = $query->first();
        if ($existing) {
            return (int) $existing->id;
        }

        return (int) DB::table('habit_logs')->insertGetId($this->filterCols('habit_logs', [
            'user_id'      => $userId,
            'log_date'     => $dt->toDateString(),
            'sleep_hours'  => $sleep,
            'meal_freq'    => $meal,
            'stress_level' => $stress,
            'created_at'   => $dt->toDateTimeString(),
            'updated_at'   => $dt->toDateTimeString(),
        ]));
    }

    private function createEvaluation(int $userId, ?int $habitLogId, int $daysAgo, array $data): int
    {
        $dt = now()->subDays($daysAgo)->setTime(8, 35, 0);
        $query = DB::table('cds_evaluations')->where('user_id', $userId);

        if ($habitLogId && $this->hasCol('cds_evaluations', 'habit_log_id')) {
            $query->where('habit_log_id', $habitLogId);
        } else {
            $query->whereDate('created_at', $dt->toDateString());
        }

        $existing = $query->first();
        if ($existing) {
            return (int) $existing->id;
        }

        return (int) DB::table('cds_evaluations')->insertGetId($this->filterCols('cds_evaluations', [
            'user_id'             => $userId,
            'habit_log_id'        => $habitLogId,
            'rule_ids'            => json_encode($data['rule_ids']),
            'fatigue_score'       => $data['fatigue_score'],
            'gastric_score'       => $data['gastric_score'],
            'final_level'         => $data['final_level'],
            'safety'              => json_encode($data['safety'], JSON_UNESCAPED_UNICODE),
            'rules_version'       => '2.2.0',
            'cooldown_suppressed' => (int) $data['cooldown_suppressed'],
            'created_at'          => $dt->toDateTimeString(),
            'updated_at'          => $dt->toDateTimeString(),
        ]));
    }

    private function upsertTicket(string $ticketNumber, array $data): int
    {
        $existing = DB::table('consult_tickets')->where('ticket_number', $ticketNumber)->first();
        if ($existing) {
            return (int) $existing->id;
        }

        $data['ticket_number'] = $ticketNumber;
        $data['updated_at'] = now()->toDateTimeString();

        return (int) DB::table('consult_tickets')->insertGetId($this->filterCols('consult_tickets', $data));
    }

    private function seedMessagesIfEmpty(int $ticketId, array $messages): void
    {
        if (! Schema::hasTable('chat_messages')) {
            return;
        }

        $bodyCol = null;
        foreach (['message', 'body', 'content'] as $candidate) {
            if ($this->hasCol('chat_messages', $candidate)) {
                $bodyCol = $candidate;
                break;
            }
        }
        if (! $bodyCol) {
            return;
        }

        $hasMessages = DB::table('chat_messages')->where('ticket_id', $ticketId)->exists();
        if ($hasMessages) {
            return;
        }

        foreach ($messages as [$senderId, $senderRole, $text, $minutesAgo]) {
            $ts = now()->subMinutes($minutesAgo)->toDateTimeString();
            DB::table('chat_messages')->insert($this->filterCols('chat_messages', [
                'ticket_id'   => $ticketId,
                'sender_id'   => $senderId,
                'sender_role' => $senderRole,
                $bodyCol      => $text,
                'is_read'     => 1,
                'created_at'  => $ts,
                'updated_at'  => $ts,
            ]));
        }
    }

    private function upsertMedicalRecord(int $ticketId, array $data): int
    {
        $existing = DB::table('medical_records')->where('ticket_id', $ticketId)->first();
        if ($existing) {
            return (int) $existing->id;
        }

        $data['ticket_id'] = $ticketId;
        $data['updated_at'] = now()->toDateTimeString();

        return (int) DB::table('medical_records')->insertGetId($this->filterCols('medical_records', $data));
    }

    private function createAuditLogOnce(array $data): void
    {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        $query = DB::table('audit_logs')
            ->where('actor_id', $data['actor_id'])
            ->where('action', $data['action'])
            ->where('object_type', $data['object_type']);

        if ($data['object_id'] === null) {
            $query->whereNull('object_id');
        } else {
            $query->where('object_id', $data['object_id']);
        }

        if ($query->exists()) {
            return;
        }

        DB::table('audit_logs')->insert($this->filterCols('audit_logs', $data));
    }

    private function seedCbrIfTableExists(array $cases): void
    {
        if (! Schema::hasTable('cbr_cases')) {
            return;
        }

        foreach ($cases as $case) {
            $exists = $this->hasCol('cbr_cases', 'medical_record_id')
                ? DB::table('cbr_cases')->where('medical_record_id', $case['medical_record_id'])->exists()
                : false;

            if ($exists) {
                continue;
            }

            $case['updated_at'] = now()->toDateTimeString();
            DB::table('cbr_cases')->insert($this->filterCols('cbr_cases', $case));
        }
    }
}
