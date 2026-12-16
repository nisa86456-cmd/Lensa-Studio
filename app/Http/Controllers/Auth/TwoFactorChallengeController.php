<?php

namespace App\Http\Controllers\Auth;

use App\EmailOtpManager;
use App\Http\Controllers\Controller;
use App\Models\LoginApprovalSession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    /**
     * Batas percobaan verifikasi kode per pengguna dan IP setiap menit.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Jeda pengiriman ulang kode OTP dalam detik.
     */
    private const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Kunci sesi untuk pengguna yang menunggu verifikasi 2FA.
     */
    private const PENDING_USER_KEY = 'two_factor.user_id';

    private const PENDING_REMEMBER_KEY = 'two_factor.remember';

    private const PENDING_EXPIRES_KEY = 'two_factor.expires_at';

    private const PENDING_APPROVAL_KEY = 'two_factor.approval_id';

    /**
     * Kelola pengiriman dan verifikasi kode OTP email.
     */
    public function __construct(private readonly EmailOtpManager $emailOtp) {}

    /**
     * Tampilkan formulir verifikasi kode OTP.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()
                ->route('login')
                ->with('status', 'Sesi verifikasi dua faktor tidak ditemukan. Silakan masuk kembali.');
        }

        $approval = $this->pendingApproval($request, $user);

        if ($approval === null) {
            $this->clearPendingSession($request);

            return redirect()
                ->route('login')
                ->with('warning', 'Sesi persetujuan login tidak ditemukan. Silakan masuk kembali.');
        }

        if ($approval->isExpired()) {
            $this->clearPendingSession($request);

            return redirect()
                ->route('login')
                ->with('warning', 'Sesi persetujuan login sudah kedaluwarsa. Silakan masuk kembali.');
        }

        return view('auth.two-factor-challenge', [
            'email' => $user->email,
            'approved' => $approval->isApproved(),
        ]);
    }

    /**
     * Verifikasi kode OTP lalu masuk ke dashboard.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
            'code.digits' => 'Kode OTP harus terdiri dari 6 digit.',
        ]);

        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()
                ->route('login')
                ->with('status', 'Sesi verifikasi dua faktor tidak ditemukan. Silakan masuk kembali.');
        }

        $approval = $this->pendingApproval($request, $user);

        if ($approval === null || $approval->isExpired()) {
            $this->clearPendingSession($request);

            return redirect()
                ->route('login')
                ->with('warning', 'Sesi persetujuan login tidak valid atau sudah kedaluwarsa. Silakan masuk kembali.');
        }

        if (! $approval->isApproved()) {
            throw ValidationException::withMessages([
                'code' => 'Setujui percobaan login melalui email terlebih dahulu sebelum memasukkan kode OTP.',
            ]);
        }

        $this->ensureIsNotRateLimited($request);

        if (! $this->emailOtp->verify($user, EmailOtpManager::PURPOSE_LOGIN, (string) $request->input('code'))) {
            RateLimiter::hit($this->throttleKey($request));

            throw ValidationException::withMessages([
                'code' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));

        $remember = (bool) $request->session()->pull(self::PENDING_REMEMBER_KEY, false);

        $request->session()->forget([
            self::PENDING_USER_KEY,
            self::PENDING_EXPIRES_KEY,
            self::PENDING_APPROVAL_KEY,
        ]);

        Auth::login($user, $remember);

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Kirim ulang kode OTP ke alamat email pengguna.
     *
     * @throws ValidationException
     */
    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()
                ->route('login')
                ->with('status', 'Sesi verifikasi dua faktor tidak ditemukan. Silakan masuk kembali.');
        }

        $approval = $this->pendingApproval($request, $user);

        if ($approval === null || $approval->isExpired() || ! $approval->isApproved()) {
            throw ValidationException::withMessages([
                'code' => 'Setujui percobaan login melalui email terlebih dahulu sebelum meminta kode OTP baru.',
            ]);
        }

        $throttleKey = $this->resendThrottleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'code' => 'Tunggu '.$seconds.' detik sebelum meminta kode OTP baru.',
            ]);
        }

        RateLimiter::hit($throttleKey, self::RESEND_COOLDOWN_SECONDS);

        $this->emailOtp->send($user, EmailOtpManager::PURPOSE_LOGIN);

        return back()->with('status', 'Kode OTP baru telah dikirim ke alamat email Anda.');
    }

    /**
     * Ambil pengguna yang sedang menunggu verifikasi bila sesinya masih berlaku.
     */
    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get(self::PENDING_USER_KEY);
        $expiresAt = (int) $request->session()->get(self::PENDING_EXPIRES_KEY, 0);

        if ($userId === null || $expiresAt < now()->getTimestamp()) {
            $this->clearPendingSession($request);

            return null;
        }

        return User::query()->find($userId);
    }

    /**
     * Ambil sesi persetujuan login yang terkait dengan percobaan masuk ini.
     */
    private function pendingApproval(Request $request, User $user): ?LoginApprovalSession
    {
        $approvalId = $request->session()->get(self::PENDING_APPROVAL_KEY);

        if ($approvalId === null) {
            return null;
        }

        return LoginApprovalSession::query()
            ->with('user')
            ->whereKey($approvalId)
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * Bersihkan seluruh data sesi percobaan masuk yang tertunda.
     */
    private function clearPendingSession(Request $request): void
    {
        $request->session()->forget([
            self::PENDING_USER_KEY,
            self::PENDING_REMEMBER_KEY,
            self::PENDING_EXPIRES_KEY,
            self::PENDING_APPROVAL_KEY,
        ]);
    }

    /**
     * Tolak percobaan verifikasi yang melewati batas percobaan gagal.
     *
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request), self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request));

        throw ValidationException::withMessages([
            'code' => 'Terlalu banyak percobaan verifikasi. Silakan coba lagi dalam '.$seconds.' detik.',
        ]);
    }

    /**
     * Kunci rate limiter gabungan pengguna tertunda dan IP.
     */
    private function throttleKey(Request $request): string
    {
        $userId = $request->session()->get(self::PENDING_USER_KEY);

        return 'two-factor|'.$userId.'|'.$request->ip();
    }

    /**
     * Kunci rate limiter untuk permintaan pengiriman ulang OTP.
     */
    private function resendThrottleKey(Request $request): string
    {
        $userId = $request->session()->get(self::PENDING_USER_KEY);

        return 'email-otp-resend|'.$userId.'|'.$request->ip();
    }
}
