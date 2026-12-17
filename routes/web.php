<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CdsRuleController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Doctor\CbrCaseController;
use App\Http\Controllers\Doctor\ConsultationController;
use App\Http\Controllers\Doctor\DashboardController as DoctorDashboardController;
use App\Http\Controllers\Doctor\PatientController;
use App\Http\Controllers\Doctor\RequestController;
use App\Http\Controllers\Doctor\SafetyContextController;
use App\Http\Controllers\Doctor\ScheduleController;
use App\Http\Controllers\Student\BodyWeightController;
use App\Http\Controllers\Student\ConsultationController as StudentConsultationController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\HabitController as StudentHabitController;
use App\Http\Controllers\Student\HistoryController as StudentHistoryController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\WeeklyCheckinController;
use App\Services\CdsEvaluatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Redirect root to login or the authenticated user's dashboard.
Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user === null) {
        return redirect()->route('login');
    }

    if ($user->isStudent()) {
        return redirect()->route($user->isVerified() ? 'student.home' : 'verification.notice');
    }

    if ($user->isDoctor()) {
        return redirect()->route('doctor.dashboard');
    }

    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('login');
});

// Authentication Routes (AUTH-01, AUTH-02, AUTH-03)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('/login/staff', [AuthController::class, 'showStaffLoginForm'])->name('login.staff');

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Pending Verification Notice (AUTH-05)
Route::get('/verification/notice', function () {
    return view('auth.pending-verification');
})->name('verification.notice')->middleware('auth');

// Protected Routes with RBAC Middleware (AUTH-04)
Route::middleware(['auth'])->group(function () {
    // Student Routes (Protected by role:student and verified_student)
    Route::prefix('student')->name('student.')->middleware(['role:student', 'verified_student'])->group(function () {
        Route::get('/home', [StudentDashboardController::class, 'index'])->name('home');
        Route::post('/habit-logs', [StudentHabitController::class, 'store'])->name('habit-logs.store');
        Route::post('/weekly-checkins', [WeeklyCheckinController::class, 'store'])->name('weekly-checkins.store');
        Route::post('/weekly-checkins/snooze', [WeeklyCheckinController::class, 'snooze'])->name('weekly-checkins.snooze');
        Route::post('/body-weights', [BodyWeightController::class, 'store'])->name('body-weights.store');
        Route::post('/alerts/dismiss', [StudentHabitController::class, 'dismissAlert'])->name('alerts.dismiss');

        Route::get('/help', function (CdsEvaluatorService $evaluator) {
            return view('student.help', ['safetyTexts' => $evaluator->safetyTexts()]);
        })->name('help');

        Route::get('/history', [StudentHistoryController::class, 'index'])->name('history');
        Route::get('/history/{habitLog}', [StudentHistoryController::class, 'show'])
            ->whereNumber('habitLog')
            ->name('history.show');

        Route::get('/consultation', [StudentConsultationController::class, 'index'])->name('consultation');
        Route::post('/consultations', [StudentConsultationController::class, 'store'])->name('consultations.store');
        Route::get('/consultations/{ticket}/waiting', [StudentConsultationController::class, 'waiting'])
            ->whereNumber('ticket')
            ->name('consultations.waiting');
        Route::get('/consultations/{ticket}/status', [StudentConsultationController::class, 'statusJson'])
            ->whereNumber('ticket')
            ->name('consultations.status');
        Route::get('/consultations/{ticket}', [StudentConsultationController::class, 'show'])
            ->whereNumber('ticket')
            ->name('consultations.show');
        Route::get('/consultations/{ticket}/messages', [StudentConsultationController::class, 'messagesJson'])
            ->whereNumber('ticket')
            ->name('consultations.messages');
        Route::post('/consultations/{ticket}/messages', [StudentConsultationController::class, 'sendMessage'])
            ->whereNumber('ticket')
            ->name('consultations.messages.store');
        Route::get('/consultation-history', [StudentConsultationController::class, 'history'])
            ->name('consultations.history');

        Route::get('/notifications', [StudentConsultationController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [StudentConsultationController::class, 'markNotificationsRead'])
            ->name('notifications.read');

        Route::get('/profile', [StudentProfileController::class, 'edit'])->name('profile');
        Route::put('/profile', [StudentProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/clinical', [StudentProfileController::class, 'updateClinical'])
            ->name('profile.clinical.update');
        Route::put('/profile/password', [StudentProfileController::class, 'updatePassword'])
            ->name('profile.password.update');
    });

    // Doctor Routes (Protected by role:doctor)
    Route::prefix('doctor')->name('doctor.')->middleware(['role:doctor'])->group(function () {
        Route::get('/dashboard', [DoctorDashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/requests', [RequestController::class, 'index'])
            ->name('requests');
        Route::post('/requests/{ticket}/accept', [RequestController::class, 'accept'])
            ->whereNumber('ticket')
            ->name('requests.accept');
        Route::post('/requests/{ticket}/decline', [RequestController::class, 'decline'])
            ->whereNumber('ticket')
            ->name('requests.decline');

        Route::get('/patients', [PatientController::class, 'index'])
            ->name('patients');
        Route::get('/patients/{student}', [PatientController::class, 'show'])
            ->whereNumber('student')
            ->name('patients.show');

        Route::get('/schedule', [ScheduleController::class, 'edit'])
            ->name('schedule');
        Route::put('/schedule', [ScheduleController::class, 'update'])
            ->name('schedule.update');
        Route::post('/schedule/toggle-online', [ScheduleController::class, 'toggleOnline'])
            ->name('schedule.toggle-online');

        Route::get('/cbr-cases', [CbrCaseController::class, 'index'])->name('cbr-cases');
        Route::post('/cbr-cases/{case}/approve', [CbrCaseController::class, 'approve'])
            ->whereNumber('case')
            ->name('cbr-cases.approve');
        Route::post('/cbr-cases/{case}/reject', [CbrCaseController::class, 'reject'])
            ->whereNumber('case')
            ->name('cbr-cases.reject');

        Route::get('/consultation', [SafetyContextController::class, 'index'])->name('consultation');
        Route::get('/consultation/{ticket}', [SafetyContextController::class, 'show'])
            ->whereNumber('ticket')
            ->name('consultation.show');
        Route::get('/consultation/{ticket}/messages', [ConsultationController::class, 'messages'])
            ->whereNumber('ticket')
            ->name('consultation.messages');
        Route::post('/consultation/{ticket}/messages', [ConsultationController::class, 'sendMessage'])
            ->whereNumber('ticket')
            ->name('consultation.messages.store');
        Route::post('/consultation/{ticket}/close', [ConsultationController::class, 'closeSession'])
            ->whereNumber('ticket')
            ->name('consultation.close');

        Route::get('/profile', [\App\Http\Controllers\Doctor\ProfileController::class, 'edit'])
            ->name('profile');
        Route::put('/profile', [\App\Http\Controllers\Doctor\ProfileController::class, 'updateProfile'])
            ->name('profile.update');
        Route::put('/profile/password', [\App\Http\Controllers\Doctor\ProfileController::class, 'updatePassword'])
            ->name('profile.password');
        Route::put('/profile/notifications', [\App\Http\Controllers\Doctor\ProfileController::class, 'updateNotifications'])
            ->name('profile.notifications');
    });

    // Admin Routes (Protected by role:admin)
    Route::prefix('admin')->name('admin.')->middleware(['role:admin'])->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/users', [UserManagementController::class, 'index'])
            ->name('users');
        Route::post('/users/bulk-approve', [UserManagementController::class, 'bulkApprove'])
            ->name('users.bulk-approve');
        Route::post('/users/{user}/approve', [UserManagementController::class, 'approve'])
            ->whereNumber('user')
            ->name('users.approve');
        Route::post('/users/{user}/reject', [UserManagementController::class, 'reject'])
            ->whereNumber('user')
            ->name('users.reject');
        Route::post('/users/doctors', [UserManagementController::class, 'storeDoctor'])
            ->name('users.doctors.store');

        Route::get('/cds-rules', [CdsRuleController::class, 'index'])
            ->name('cds-rules');
        Route::post('/cds-rules', [CdsRuleController::class, 'update'])
            ->name('cds-rules.update');

        Route::get('/audit-log', [AuditLogController::class, 'index'])
            ->name('audit-log');
        Route::get('/audit-log/export', [AuditLogController::class, 'exportCsv'])
            ->name('audit-log.export');

        Route::get('/system', [SystemController::class, 'index'])
            ->name('system');
        Route::post('/system/clear-cache', [SystemController::class, 'clearCache'])
            ->name('system.clear-cache');
        Route::post('/system/expire-tickets', [SystemController::class, 'expireOverdueTickets'])
            ->name('system.expire-tickets');
    });
});
