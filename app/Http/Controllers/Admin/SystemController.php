<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CdsEvaluation;
use App\Models\ChatMessage;
use App\Models\ConsultTicket;
use App\Models\HabitLog;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

class SystemController extends Controller
{
    public function index(): View
    {
        $dbConnected = false;
        $dbDriver = config('database.default');
        $dbName = config("database.connections.{$dbDriver}.database");

        try {
            DB::connection()->getPdo();
            $dbConnected = true;
        } catch (Throwable) {
            $dbConnected = false;
        }

        $tableCounts = [
            ['label' => 'Pengguna (users)', 'count' => User::count(), 'desc' => 'Mahasiswa, dokter, dan administrator'],
            ['label' => 'Log Kebiasaan (habit_logs)', 'count' => HabitLog::count(), 'desc' => 'Catatan harian tidur, makan, stres, & gejala'],
            ['label' => 'Evaluasi CDS (cds_evaluations)', 'count' => CdsEvaluation::count(), 'desc' => 'Hasil skoring deterministik & tanda bahaya'],
            ['label' => 'Tiket Konsultasi (consult_tickets)', 'count' => ConsultTicket::count(), 'desc' => 'Antrean permintaan dan sesi konsultasi'],
            ['label' => 'Pesan Chat (chat_messages)', 'count' => ChatMessage::count(), 'desc' => 'Riwayat percakapan dokter-mahasiswa'],
            ['label' => 'Rekam Medis (medical_records)', 'count' => MedicalRecord::count(), 'desc' => 'Catatan klinis sesi yang telah ditutup'],
            ['label' => 'Log Audit (audit_logs)', 'count' => AuditLog::count(), 'desc' => 'Jejak akses data sensitif & aksi admin'],
        ];

        $overdueTicketsCount = ConsultTicket::where('status', 'requested')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<', now())
            ->count();

        return view('admin.system', [
            'health' => [
                'db_connected' => $dbConnected,
                'db_driver' => strtoupper((string) $dbDriver),
                'db_name' => $dbName,
                'laravel_version' => app()->version(),
                'php_version' => PHP_VERSION,
                'environment' => app()->environment(),
                'timezone' => config('app.timezone'),
                'server_time' => now()->translatedFormat('d M Y, H:i:s'),
            ],
            'tableCounts' => $tableCounts,
            'overdueTicketsCount' => $overdueTicketsCount,
        ]);
    }

    public function clearCache(Request $request): RedirectResponse
    {
        Artisan::call('view:clear');
        Artisan::call('cache:clear');

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'SYSTEM_CACHE_CLEARED',
            'object_type' => 'system',
            'object_id' => null,
            'details' => ['commands' => ['view:clear', 'cache:clear']],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Cache tampilan dan aplikasi berhasil dibersihkan.');
    }

    public function expireOverdueTickets(Request $request): RedirectResponse
    {
        $expiredCount = ConsultTicket::where('status', 'requested')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<', now())
            ->update(['status' => 'expired']);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'SYSTEM_OVERDUE_TICKETS_EXPIRED',
            'object_type' => 'consult_tickets',
            'object_id' => null,
            'details' => ['expired_count' => $expiredCount],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "{$expiredCount} tiket melewati batas waktu 30 menit diperbarui menjadi kedaluwarsa.");
    }
}