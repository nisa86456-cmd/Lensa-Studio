<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginApprovalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use Illuminate\Support\Facades\Route;

// Halaman muka publik untuk pelanggan tanpa perlu akun.
Route::get('/', WelcomeController::class)
    ->name('home');
Route::get('/syarat-ketentuan', TermsController::class)
    ->name('terms');
Route::get('/booking', [PublicBookingController::class, 'create'])
    ->name('booking.create');
Route::post('/booking', [PublicBookingController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('booking.store');q11111111111111111111111111
Route::get('/booking/sukses', [PublicBookingController::class, 'success'])
    ->name('booking.success');
Route::post('/booking/sukses/konfirmasi', [PublicBookingController::class, 'confirmSuccessTerms'])
    ->name('booking.success.terms');

// Aksi dari email konfirmasi login; token acak bertindak sebagai kredensial sementara.
Route::get('/login/approval/{token}/approve', [LoginApprovalController::class, 'confirmApprove'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9_-]+')
    ->name('login.approval.confirm-approve');
Route::post('/login/approval/{token}/approve', [LoginApprovalController::class, 'approve'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9_-]+')
    ->name('login.approval.approve');
Route::get('/login/approval/{token}/reject', [LoginApprovalController::class, 'confirmReject'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9_-]+')
    ->name('login.approval.confirm-reject');
Route::post('/login/approval/{token}/reject', [LoginApprovalController::class, 'reject'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9_-]+')
    ->name('login.approval.reject');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])
        ->name('login');

    Route::get('/session-locked', [LoginController::class, 'showLockedScreen'])
        ->name('session.locked');

    Route::post('/login', [LoginController::class, 'login'])
        ->name('login.attempt');

    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])
        ->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->name('two-factor.verify');
    Route::post('/two-factor-challenge/resend', [TwoFactorChallengeController::class, 'resend'])
        ->name('two-factor.resend');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
        ->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])
        ->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'resetPassword'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Booking jadwal aktif dan riwayatnya.
    Route::get('/bookings/history', [BookingController::class, 'history'])
        ->name('bookings.history');
    Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])
        ->name('bookings.status');
    Route::resource('bookings', BookingController::class)
        ->except('show');

    // Konfirmasi pembayaran booking.
    Route::patch('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])
        ->name('payments.confirm');
    Route::patch('/payments/{payment}/reject', [PaymentController::class, 'reject'])
        ->name('payments.reject');
    Route::resource('payments', PaymentController::class)
        ->only(['index', 'store']);

    // Katalog paket foto dan klien.
    Route::resource('packages', PackageController::class)
        ->except('show');
    Route::resource('clients', ClientController::class)
        ->except('show');

    // Laporan dan pengaturan.
    Route::get('/reports', ReportController::class)
        ->name('reports.index');
    Route::get('/settings', [SettingController::class, 'edit'])
        ->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])
        ->name('settings.update');
    Route::put('/settings/password', [SettingController::class, 'updatePassword'])
        ->name('settings.password');

    // Aktivasi dan pengelolaan autentikasi dua faktor (OTP email).
    Route::get('/settings/two-factor', [TwoFactorController::class, 'showSetup'])
        ->name('two-factor.setup');
    Route::post('/settings/two-factor', [TwoFactorController::class, 'enable'])
        ->name('two-factor.enable');
    Route::post('/settings/two-factor/confirm', [TwoFactorController::class, 'confirm'])
        ->name('two-factor.confirm');
    Route::post('/settings/two-factor/resend', [TwoFactorController::class, 'resend'])
        ->name('two-factor.setup.resend');
    Route::delete('/settings/two-factor', [TwoFactorController::class, 'disable'])
        ->name('two-factor.disable');
    Route::delete('/settings/two-factor/setup', [TwoFactorController::class, 'cancel'])
        ->name('two-factor.cancel');

    // Manajemen akun staf khusus admin super.
    Route::middleware('super_admin')->group(function (): void {
        Route::resource('users', UserController::class)
            ->except('show');
    });

    Route::post('/session/heartbeat', [LoginController::class, 'heartbeat'])
        ->name('session.heartbeat');
    Route::post('/session/lock', [LoginController::class, 'lock'])
        ->name('session.lock');

    Route::post('/logout', [LoginController::class, 'logout'])
        ->name('logout');
});
