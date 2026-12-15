<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\ConsultTicket;
use App\Models\Doctor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TicketLifecycleService
{
    public const DEFAULT_ONLINE_EXPIRY_MINUTES = 30;

    public function onlineExpiryMinutes(): int
    {
        return self::DEFAULT_ONLINE_EXPIRY_MINUTES;
    }

    public function computeExpiryForDoctor(Doctor $doctor, ?Carbon $from = null): Carbon
    {
        $from ??= now();

        if ($doctor->is_online) {
            return $from->copy()->addMinutes($this->onlineExpiryMinutes());
        }

        return $this->nextScheduledPractice($doctor, $from);
    }

    /**
     * Tandai tiket requested yang melewati batas expired_at menjadi expired.
     */
    public function expireStaleTickets(?User $student = null): int
    {
        $now = now();
        $query = ConsultTicket::query()
            ->where('status', 'requested')
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', $now);

        if ($student !== null) {
            $query->where('student_id', $student->id);
        }

        $expiredTickets = $query->get();

        if ($expiredTickets->isEmpty()) {
            return 0;
        }

        foreach ($expiredTickets as $ticket) {
            $this->expireTicket($ticket);
        }

        return $expiredTickets->count();
    }

    public function expireTicket(ConsultTicket $ticket): bool
    {
        return DB::transaction(function () use ($ticket): bool {
            $lockedTicket = ConsultTicket::query()
                ->whereKey($ticket->id)
                ->where('status', 'requested')
                ->lockForUpdate()
                ->first();

            if (
                $lockedTicket === null
                || $lockedTicket->expired_at === null
                || $lockedTicket->expired_at->isAfter(now())
            ) {
                return false;
            }

            $lockedTicket->update(['status' => 'expired']);

            AppNotification::create([
                'user_id' => $lockedTicket->student_id,
                'type' => 'ticket_expired',
                'title' => 'Tiket Konsultasi Kedaluwarsa',
                'body' => "Permintaan {$lockedTicket->ticket_number} melewati batas waktu respons. Silakan pilih dokter lain yang tersedia.",
                'action_url' => route('student.consultation', [], false),
            ]);

            AuditLog::create([
                'actor_id' => $lockedTicket->student_id,
                'action' => 'TICKET_EXPIRED',
                'object_type' => 'consult_tickets',
                'object_id' => $lockedTicket->id,
                'details' => [
                    'ticket_number' => $lockedTicket->ticket_number,
                    'doctor_id' => $lockedTicket->doctor_id,
                ],
                'created_at' => now(),
            ]);

            return true;
        });
    }

    private function nextScheduledPractice(Doctor $doctor, Carbon $from): Carbon
    {
        $schedule = $doctor->practiceScheduleMap();

        if (! is_array($schedule)) {
            return $from->copy()->addDay()->setTime(8, 0, 0);
        }

        $dayNames = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        for ($offset = 0; $offset < 7; $offset++) {
            $candidate = $from->copy()->addDays($offset)->startOfDay();
            $entry = $schedule[$dayNames[$candidate->format('l')]] ?? null;

            if (! is_string($entry) || ! preg_match('/^(\d{2}:\d{2})\s+-\s+(\d{2}:\d{2})$/', $entry, $matches)) {
                continue;
            }

            [$hours, $minutes] = array_map('intval', explode(':', $matches[1]));
            $practiceStart = $candidate->copy()->setTime($hours, $minutes);

            if ($offset === 0 && $practiceStart->lessThanOrEqualTo($from)) {
                continue;
            }

            return $practiceStart;
        }

        return $from->copy()->addDay()->setTime(8, 0, 0);
    }
}
