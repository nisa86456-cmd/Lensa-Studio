<?php

namespace App\Http\Controllers;

use App\EmailOtpManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    /**
     * Kunci sesi untuk menandai proses aktivasi OTP email sedang berjalan.
     */
    private const SETUP_STARTED_KEY = 'two_factor.setup_started';

    /**
     * Jedakan pengiriman ulang kode OTP dalam detik.
     */
    private const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Kelola pengiriman dan verifikasi kode OTP email.
     */
    public function __construct(private readonly EmailOtpManager $emailOtp) {}

    /**
     * Halaman konfirmasi kode OTP untuk mengaktifkan 2FA.
     */
    public function showSetup(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorAuthenticationEnabled()) {
            return redirect()
                ->route('settings.edit')
                ->with('status', 'Autentikasi dua faktor sudah aktif.');
        }

        if (! $request->session()->get(self::SETUP_STARTED_KEY)) {
            return redirect()
                ->route('settings.edit')
                ->with('error', 'Mulai proses aktivasi 2FA terlebih dahulu.');
        }

        return view('settings.two-factor', [
            'email' => $user->email,
        ]);
    }

    /**
     * Kirim kode OTP ke email pengguna dan mulai proses aktivasi 2FA.
     */
    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorAuthenticationEnabled()) {
            return redirect()
                ->route('settings.edit')
                ->with('error', 'Autentikasi dua faktor sudah aktif.');
        }

        $request->session()->put(self::SETUP_STARTED_KEY, true);

        $this->emailOtp->send($user, EmailOtpManager::PURPOSE_SETUP);

        return redirect()
            ->route('two-factor.setup')
            ->with('status', 'Kode OTP telah dikirim ke alamat email Anda.');
    }

    /**
     * Verifikasi kode OTP lalu aktifkan 2FA.
     *
     * @throws ValidationException
     */
    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 digit.',
        ]);

        if (! $request->session()->get(self::SETUP_STARTED_KEY)) {
            return redirect()
                ->route('settings.edit')
                ->with('error', 'Sesi aktivasi 2FA kedaluwarsa. Silakan mulai lagi.');
        }

        $user = $request->user();

        if (! $this->emailOtp->verify($user, EmailOtpManager::PURPOSE_SETUP, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        $user->two_factor_confirmed_at = now();
        $user->save();

        $request->session()->forget(self::SETUP_STARTED_KEY);

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Autentikasi dua faktor berhasil diaktifkan.');
    }

    /**
     * Batalkan proses aktivasi 2FA.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SETUP_STARTED_KEY);

        $this->emailOtp->forget($request->user(), EmailOtpManager::PURPOSE_SETUP);

        return redirect()->route('settings.edit');
    }

    /**
     * Kirim ulang kode OTP saat proses aktivasi 2FA.
     *
     * @throws ValidationException
     */
    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorAuthenticationEnabled()) {
            return redirect()
                ->route('settings.edit')
                ->with('error', 'Autentikasi dua faktor sudah aktif.');
        }

        if (! $request->session()->get(self::SETUP_STARTED_KEY)) {
            return redirect()
                ->route('settings.edit')
                ->with('error', 'Sesi aktivasi 2FA kedaluwarsa. Silakan mulai lagi.');
        }

        $throttleKey = 'email-otp-setup-resend|'.$user->getKey().'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'code' => 'Tunggu '.$seconds.' detik sebelum meminta kode OTP baru.',
            ]);
        }

        RateLimiter::hit($throttleKey, self::RESEND_COOLDOWN_SECONDS);

        $this->emailOtp->send($user, EmailOtpManager::PURPOSE_SETUP);

        return back()->with('status', 'Kode OTP baru telah dikirim ke alamat email Anda.');
    }

    /**
     * Nonaktifkan 2FA setelah memverifikasi kata sandi pengguna.
     */
    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
        ]);

        $user = $request->user();
        $user->two_factor_confirmed_at = null;
        $user->save();

        $request->session()->forget(self::SETUP_STARTED_KEY);

        $this->emailOtp->forget($user, EmailOtpManager::PURPOSE_SETUP);

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Autentikasi dua faktor dinonaktifkan.');
    }
}
