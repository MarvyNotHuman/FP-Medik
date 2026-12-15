<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'student'); // student | doctor | admin
        if (! in_array($tab, ['student', 'doctor', 'admin'], true)) {
            $tab = 'student';
        }

        $statusFilter = $request->query('status', 'all'); // all | pending | verified | rejected
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with('doctorProfile')
            ->where('role', $tab)
            ->when($statusFilter !== 'all', fn ($q) => $q->where('verification_status', $statusFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN verification_status = 'pending' THEN 0 WHEN verification_status = 'verified' THEN 1 ELSE 2 END ASC")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'student' => User::where('role', 'student')->count(),
            'doctor' => User::where('role', 'doctor')->count(),
            'admin' => User::where('role', 'admin')->count(),
            'pending_students' => User::where('role', 'student')->where('verification_status', 'pending')->count(),
        ];

        return view('admin.users', [
            'users' => $users,
            'tab' => $tab,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'counts' => $counts,
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        if (! $user->isStudent() || $user->verification_status !== 'pending') {
            return back()->with('error', 'Hanya akun mahasiswa yang menunggu verifikasi yang dapat disetujui.');
        }

        $user->update(['verification_status' => 'verified']);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'USER_VERIFICATION_APPROVED',
            'object_type' => 'users',
            'object_id' => $user->id,
            'details' => [
                'target_name' => $user->name,
                'target_nim' => $user->nim,
                'role' => $user->role,
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Akun {$user->name} berhasil diverifikasi.");
    }

    public function bulkApprove(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ], [
            'user_ids.required' => 'Pilih minimal satu akun mahasiswa untuk disetujui.',
        ]);

        $affected = User::whereIn('id', $validated['user_ids'])
            ->where('role', 'student')
            ->where('verification_status', 'pending')
            ->update(['verification_status' => 'verified']);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'USER_BULK_VERIFICATION_APPROVED',
            'object_type' => 'users',
            'object_id' => null,
            'details' => [
                'user_ids' => $validated['user_ids'],
                'approved_count' => $affected,
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "{$affected} akun mahasiswa berhasil diverifikasi sekaligus.");
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun admin yang sedang digunakan.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'reason.required' => 'Alasan penolakan atau penonaktifan wajib diisi.',
            'reason.min' => 'Alasan minimal 5 karakter.',
        ]);

        $user->update(['verification_status' => 'rejected']);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'action' => 'USER_REJECTED_OR_DEACTIVATED',
            'object_type' => 'users',
            'object_id' => $user->id,
            'details' => [
                'target_name' => $user->name,
                'target_nim' => $user->nim,
                'reason' => trim($validated['reason']),
            ],
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Status akun {$user->name} diubah menjadi ditolak/nonaktif.");
    }

    public function storeDoctor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'specialization' => ['required', 'string', 'max:120'],
            'sip_number' => ['nullable', 'string', 'max:80'],
            'practice_schedule' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', Password::min(8)],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $user = User::create([
                'name' => trim($validated['name']),
                'nim' => null,
                'email' => trim($validated['email']),
                'password' => Hash::make($validated['password']),
                'role' => 'doctor',
                'verification_status' => 'verified',
            ]);

            Doctor::create([
                'user_id' => $user->id,
                'specialization' => trim($validated['specialization']),
                'sip_number' => $validated['sip_number'] ? trim($validated['sip_number']) : null,
                'practice_schedule' => $validated['practice_schedule'] ? trim($validated['practice_schedule']) : 'Senin - Jumat, 08:00 - 15:00',
                'is_online' => false,
            ]);

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'DOCTOR_ACCOUNT_CREATED',
                'object_type' => 'users',
                'object_id' => $user->id,
                'details' => [
                    'doctor_name' => $user->name,
                    'email' => $user->email,
                    'specialization' => $validated['specialization'],
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.users', ['tab' => 'doctor'])
            ->with('success', 'Akun dokter baru berhasil ditambahkan.');
    }
}
