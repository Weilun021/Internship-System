<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use App\Core\Router as Route;
use App\Enums\UserRole;
use App\Http\Controllers\Admin\SupervisorController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\Support\SupportController;
use App\Http\Middleware\EnsureSupervisorProfile;

Route::redirect('/', '/login');
Route::get('/contact-support', [SupportController::class, 'contact'])->name('support.contact');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::get('/verify-reset-code', [PasswordResetController::class, 'codeForm'])->name('password.code');
    Route::get('/reset-password', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::get('/verify-email/request', [EmailVerificationController::class, 'requestForm'])->name('verification.request');
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');

    // Legacy authentication routes use the current sign-in flow.
    Route::redirect('/company', '/login');
    Route::get('/company/register', fn () => redirect()->route('register', ['account_type' => 'company']))
        ->name('company.register');
    foreach ([
        '/login' => 'login',
        '/forgot-password' => 'password.request',
        '/verify-reset-code' => 'password.code',
        '/reset-password' => 'password.reset',
        '/verify-email/request' => 'verification.request',
        '/verify-email' => 'verification.notice',
    ] as $path => $name) {
        Route::get('/company'.$path, fn () => redirect()->route($name))->name('company.'.$name);
    }

    foreach (['', 'company'] as $prefix) {
        Route::prefix($prefix)->name($prefix === '' ? '' : 'company.')->group(function () {
            Route::post('/login', [SessionController::class, 'store'])
                ->middleware('throttle:login')->name('login.store');
            Route::post('/register', [RegistrationController::class, 'store'])
                ->middleware('throttle:registration')->name('register.store');
            Route::post('/forgot-password', [PasswordResetController::class, 'sendCode'])
                ->middleware('throttle:reset-code-send')->name('password.email');
            Route::post('/verify-reset-code', [PasswordResetController::class, 'verifyCode'])
                ->middleware('throttle:reset-code-check')->name('password.code.verify');
            Route::post('/resend-reset-code', [PasswordResetController::class, 'resend'])
                ->middleware('throttle:reset-code-send')->name('password.code.resend');
            Route::post('/reset-password', [PasswordResetController::class, 'reset'])
                ->middleware('throttle:password-reset')->name('password.store');
            Route::post('/verify-email/request', [EmailVerificationController::class, 'send'])
                ->middleware('throttle:verification-code-send')->name('verification.send');
            Route::post('/verify-email', [EmailVerificationController::class, 'verify'])
                ->middleware('throttle:verification-code-check')->name('verification.verify');
            Route::post('/verify-email/resend', [EmailVerificationController::class, 'resend'])
                ->middleware('throttle:verification-code-send')->name('verification.resend');
        });
    }
});

Route::middleware(['auth', 'active', 'auth.session', \App\Http\Middleware\EnforceCohortCutoff::class, EnsureSupervisorProfile::class, \App\Http\Middleware\EnsureStudentProfile::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'redirect'])->name('dashboard');

    foreach (UserRole::cases() as $role) {
        Route::get('/workspace/'.$role->value, DashboardController::class)
            ->middleware('role:'.$role->value)
            ->name('workspace.'.$role->value);
    }

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/supervisors', [SupervisorController::class, 'index'])->name('supervisors.index');
        Route::get('/supervisors/create', [SupervisorController::class, 'create'])->name('supervisors.create');
        Route::post('/supervisors', [SupervisorController::class, 'store'])
            ->middleware('throttle:supervisor-creation')->name('supervisors.store');
        Route::get('/supervisors/{supervisor}/delete', [SupervisorController::class, 'confirmDelete'])->name('supervisors.delete-confirm');
        Route::get('/supervisors/{supervisor}', [SupervisorController::class, 'show'])->withTrashed()->name('supervisors.show');
        Route::patch('/supervisors/{supervisor}', [SupervisorController::class, 'update'])->name('supervisors.update');
        Route::delete('/supervisors/{supervisor}', [SupervisorController::class, 'destroy'])->name('supervisors.destroy');
        Route::post('/supervisors/{supervisor}/restore', [SupervisorController::class, 'restore'])->withTrashed()->name('supervisors.restore');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/edit', [ProfileController::class, 'form'])->name('profile.form');
    Route::get('/support', [ProfileController::class, 'support'])
        ->middleware('role:student,supervisor,company')->name('profile.support');
    Route::get('/support/requests', [SupportController::class, 'index'])->name('support.index');
    Route::post('/support/requests', [SupportController::class, 'store'])->middleware('throttle:20,1')->name('support.store');
    Route::get('/support/requests/{ticket}', [SupportController::class, 'show'])->name('support.show');
    Route::post('/support/requests/{ticket}/replies', [SupportController::class, 'reply'])->middleware('throttle:30,1')->name('support.reply');
    Route::get('/support/requests/{ticket}/attachment', [SupportController::class, 'attachment'])->name('support.attachment');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/photo', [ProfilePhotoController::class, 'show'])->name('profile.photo.show');
    Route::post('/profile/photo', [ProfilePhotoController::class, 'store'])
        ->middleware('throttle:profile-photo-upload')->name('profile.photo.store');
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])->name('password.edit');
    Route::post('/password/code', [PasswordChangeController::class, 'sendCode'])
        ->middleware('throttle:password-change')->name('password.change.code');
    Route::post('/password/code/resend', [PasswordChangeController::class, 'resendCode'])
        ->middleware('throttle:password-change')->name('password.change.resend');
    Route::post('/password/code/verify', [PasswordChangeController::class, 'verifyCode'])
        ->middleware('throttle:password-change')->name('password.change.verify');
    Route::post('/password/change/cancel', [PasswordChangeController::class, 'cancel'])
        ->middleware('throttle:password-change')->name('password.change.cancel');
    Route::put('/password', [PasswordChangeController::class, 'update'])
        ->middleware('throttle:password-change')
        ->name('password.update');

    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    require __DIR__.'/internship.php';
});
