<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public const DEFAULT_NOTIFICATIONS = [
        'new_request'    => true,
        'incoming_chat'  => true,
        'red_flag_alert' => true,
        'daily_summary'  => false,
        'email_alerts'   => true,
    ];

    public function edit(Request $request): View
    {
        $user = $request->user();

        $profile = $user->doctorProfile()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'specialization'    => 'Dokter Umum Klinik',
                'practice_schedule' => 'Senin - Jumat, 08:00 - 15:00',
                'is_online'         => false,
            ]
        );

        $savedPrefs = is_array($profile->notification_preferences)
            ? $profile->notification_preferences
            : [];

        return view('doctor.profile', [
            'user' => $user,
            'profile' => $profile,
            'notifications' => array_merge(self::DEFAULT_NOTIFICATIONS, $savedPrefs),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('profile', [
            'name'           => ['required', 'string', 'max:120'],
            'specialization' => ['required', 'string', 'max:120'],
            'sip_number'     => ['nullable', 'string', 'max:80'],
            'phone'          => ['nullable', 'string', 'max:30'],
            'bio'            => ['nullable', 'string', 'max:500'],
            'photo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo'   => ['nullable', 'boolean'],
        ], [
            'name.required'           => 'Nama lengkap dan gelar wajib diisi.',
            'specialization.required' => 'Spesialisasi wajib diisi.',
            'bio.max'                 => 'Bio singkat maksimal 500 karakter.',
            'photo.image'             => 'File yang diunggah harus berupa gambar.',
            'photo.mimes'             => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max'               => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = $request->user();
        $profile = $user->doctorProfile()->firstOrCreate(
            ['user_id' => $user->id],
            ['specialization' => 'Dokter Umum Klinik']
        );

        $photoPath = $profile->photo_path;
        $photoAction = 'unchanged';

        if ($request->boolean('remove_photo') && $photoPath) {
            if (Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = null;
            $photoAction = 'removed';
        }

        if ($request->hasFile('photo')) {
            if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('doctor-photos', 'public');
            $photoAction = 'updated';
        }

        $user->update([
            'name' => $validated['name'],
        ]);

        $profile->update([
            'specialization' => $validated['specialization'],
            'sip_number'     => $validated['sip_number'] ?: null,
            'phone'          => $validated['phone'] ?: null,
            'bio'            => $validated['bio'] ?: null,
            'photo_path'     => $photoPath,
        ]);

        AuditLog::create([
            'actor_id'    => $user->id,
            'action'      => 'DOCTOR_PROFILE_UPDATED',
            'object_type' => 'doctor_profiles',
            'object_id'   => $profile->id,
            'details'     => [
                'doctor_name'    => $validated['name'],
                'specialization' => $validated['specialization'],
                'photo_action'   => $photoAction,
            ],
            'ip_address'  => $request->ip(),
            'created_at'  => now(),
        ]);

        return back()->with('success', 'Data profil dokter berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required'         => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required'                 => 'Kata sandi baru wajib diisi.',
            'password.confirmed'                => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min'                      => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::create([
            'actor_id'    => $user->id,
            'action'      => 'DOCTOR_PASSWORD_CHANGED',
            'object_type' => 'users',
            'object_id'   => $user->id,
            'details'     => [
                'doctor_name' => $user->name,
            ],
            'ip_address'  => $request->ip(),
            'created_at'  => now(),
        ]);

        return back()->with('success', 'Kata sandi akun berhasil diubah.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->doctorProfile()->firstOrCreate(
            ['user_id' => $user->id],
            ['specialization' => 'Dokter Umum Klinik']
        );

        $preferences = [];
        foreach (array_keys(self::DEFAULT_NOTIFICATIONS) as $key) {
            $preferences[$key] = $request->boolean($key);
        }

        $profile->update([
            'notification_preferences' => $preferences,
        ]);

        AuditLog::create([
            'actor_id'    => $user->id,
            'action'      => 'DOCTOR_NOTIFICATIONS_UPDATED',
            'object_type' => 'doctor_profiles',
            'object_id'   => $profile->id,
            'details'     => [
                'doctor_name' => $user->name,
                'preferences' => $preferences,
            ],
            'ip_address'  => $request->ip(),
            'created_at'  => now(),
        ]);

        return back()->with('success', 'Preferensi notifikasi berhasil disimpan.');
    }
}
