<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Doctor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    private const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function edit(Request $request): View
    {
        $doctorUser = $request->user();
        $doctorProfile = Doctor::firstOrCreate(
            ['user_id' => $doctorUser->id],
            [
                'specialization' => 'Dokter Umum Klinik',
                'practice_schedule' => json_encode([
                    'Senin' => '08:00 - 15:00',
                    'Selasa' => '08:00 - 15:00',
                    'Rabu' => '08:00 - 15:00',
                    'Kamis' => '08:00 - 15:00',
                    'Jumat' => '08:00 - 14:00',
                    'Sabtu' => 'Libur',
                    'Minggu' => 'Libur',
                ]),
                'is_online' => false,
            ]
        );

        $raw = $doctorProfile->practiceScheduleMap();

        $weeklyRows = [];
        foreach (self::DAYS as $day) {
            $entry = is_array($raw) ? ($raw[$day] ?? 'Libur') : 'Libur';
            if (is_string($entry) && str_contains($entry, '-')) {
                [$start, $end] = array_map('trim', explode('-', $entry, 2));
                $weeklyRows[$day] = ['active' => true, 'start' => $start, 'end' => $end];
            } else {
                $weeklyRows[$day] = ['active' => false, 'start' => '08:00', 'end' => '15:00'];
            }
        }

        return view('doctor.schedule', [
            'doctorProfile' => $doctorProfile,
            'weeklyRows' => $weeklyRows,
        ]);
    }

    public function toggleOnline(Request $request): RedirectResponse
    {
        $doctorUser = $request->user();
        $doctorProfile = Doctor::firstOrCreate(['user_id' => $doctorUser->id]);

        $newState = ! $doctorProfile->is_online;
        $doctorProfile->update(['is_online' => $newState]);

        AuditLog::create([
            'actor_id' => $doctorUser->id,
            'action' => 'DOCTOR_STATUS_TOGGLED',
            'object_type' => 'doctors',
            'object_id' => $doctorProfile->id,
            'details' => ['is_online' => $newState],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with(
            'success',
            $newState
                ? 'Status diubah menjadi Online. Mahasiswa dapat melihat dan mengirim permintaan konsultasi.'
                : 'Status diubah menjadi Offline.'
        );
    }

    public function update(Request $request): RedirectResponse
    {
        $doctorUser = $request->user();
        $doctorProfile = Doctor::firstOrCreate(['user_id' => $doctorUser->id]);

        $validated = $request->validate([
            'days' => ['required', 'array'],
            'days.*.active' => ['nullable', 'boolean'],
            'days.*.start' => ['required', 'date_format:H:i'],
            'days.*.end' => ['required', 'date_format:H:i'],
        ]);

        $scheduleMap = [];
        $validationErrors = [];

        foreach (self::DAYS as $day) {
            $item = $validated['days'][$day] ?? null;
            if ($item && ! empty($item['active'])) {
                if ($item['end'] <= $item['start']) {
                    $validationErrors["days.{$day}.end"] = "Jam selesai {$day} harus setelah jam mulai.";
                }

                $scheduleMap[$day] = "{$item['start']} - {$item['end']}";
            } else {
                $scheduleMap[$day] = 'Libur';
            }
        }

        if ($validationErrors !== []) {
            throw ValidationException::withMessages($validationErrors);
        }

        $doctorProfile->update([
            'practice_schedule' => json_encode($scheduleMap, JSON_UNESCAPED_UNICODE),
        ]);

        AuditLog::create([
            'actor_id' => $doctorUser->id,
            'action' => 'DOCTOR_SCHEDULE_UPDATED',
            'object_type' => 'doctors',
            'object_id' => $doctorProfile->id,
            'details' => $scheduleMap,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', 'Jadwal praktik mingguan berhasil diperbarui.');
    }
}
