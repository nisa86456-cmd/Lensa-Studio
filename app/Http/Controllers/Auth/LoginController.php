<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\LoginApprovalManager;
use App\LoginApprovalNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Batas percobaan masuk yang gagal per email dan IP sebelum diblokir.
     */
    private const MAX_LOGIN_ATTEMPTS = 5;

    /**
     * Batas percobaan masuk yang gagal per IP untuk mencegah percobaan lintas akun.
     */
    private const MAX_LOGIN_ATTEMPTS_PER_IP = 20;

    /**
     * Durasi blokir setelah batas percobaan masuk terlampaui.
     */
    private const LOGIN_LOCKOUT_SECONDS = 300;

    /**
     * Masa berlaku sesi tantangan; lebih panjang dari masa berlaku OTP agar kode bisa dikirim ulang.
     */
    private const PENDING_CHALLENGE_MINUTES = 10;

    /**
     * Kelola sesi persetujuan login melalui email.
     */
    public function __construct(private readonly LoginApprovalManager $loginApprovals) {}

    /**
     * Tampilkan formulir masuk.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Autentikasi percobaan masuk ke dashboard.
     *
     * @throws ValidationException
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'terms_agreed' => ['accepted'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'terms_agreed.accepted' => 'Anda harus menyetujui Syarat & Ketentuan sebelum masuk.',
        ]);

        $credentials = [
            'email' => $validated['email'],
            'password' => $validated['password'],
        ];

        $this->ensureIsNotRateLimited($request);

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($this->throttleKey($request), self::LOGIN_LOCKOUT_SECONDS);
            RateLimiter::hit($this->ipThrottleKey($request), self::LOGIN_LOCKOUT_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'Alamat email atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($request));
        RateLimiter::clear($this->ipThrottleKey($request));

$user = Auth::getLastAttempted();

// Single tab session: hanya aktif untuk super_admin
$newTabId = null;
if ($user && $user->role === 'super_admin') {
    // Generate new tab ID and invalidate previous tab
    $newTabId = $this->generateTabId($user, $request);
    $user->active_tab_id = $newTabId;
    $user->save();

    // Clear any previous tab session from cache
    Cache::forget('user_tab_session_'.$user->getKey());
}

if ($user->hasTwoFactorAuthenticationEnabled()) {
            $approval = $this->loginApprovals->start($user, $request);

            $user->notify(new LoginApprovalNotification(
                $approval['session'],
                $approval['token'],
                LoginApprovalManager::EXPIRES_IN_MINUTES,
            ));

            $request->session()->put([
                'two_factor.user_id' => $user->getKey(),
                'two_factor.remember' => $request->boolean('remember'),
                'two_factor.expires_at' => now()->addMinutes(self::PENDING_CHALLENGE_MINUTES)->getTimestamp(),
                'two_factor.approval_id' => $approval['session']->getKey(),
                'active_tab_id' => $newTabId,
            ]);

            $request->session()->regenerate();

            return redirect()
                ->route('two-factor.challenge')
                ->with('status', 'Email berisi detail login dan tombol konfirmasi telah dikirim ke alamat email Anda.');
        }

        Auth::login($user, $request->boolean('remember'));

        // Only set tab session for super_admin
        if ($newTabId) {
            $request->session()->put('active_tab_id', $newTabId);
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Keluar dari sesi pengguna saat ini.
     */
    public function logout(Request $request): RedirectResponse
    {
        $this->endSession($request);

        return redirect()->route('login');
    }

    /**
     * Kunci layar karena tidak ada aktivitas dan akhiri sesi pengguna.
     */
    public function lock(Request $request): RedirectResponse
    {
        $this->endSession($request);

        return redirect()->route('session.locked');
    }

    /**
     * Tampilkan layar terkunci setelah sesi berakhir karena idle.
     */
    public function showLockedScreen(): View
    {
        return view('auth.session-locked');
    }

    /**
     * Perbarui penanda aktivitas sesi dari halaman yang sedang terbuka.
     */
    public function heartbeat(): Response
    {
        // Refresh tab session - hanya untuk super_admin
        $user = Auth::user();

        if ($user && $user->active_tab_id && $user->role === 'super_admin') {
            $newTabId = $this->generateTabId($user, request());
            $user->active_tab_id = $newTabId;
            $user->save();

            Cache::forever('user_tab_session_'.$user->getKey(), $newTabId);
        }

        return response()->noContent();
    }

    /**
     * Tolak percobaan masuk yang melewati batas percobaan gagal.
     *
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(Request $request): void
    {
        $emailKey = $this->throttleKey($request);
        $ipKey = $this->ipThrottleKey($request);

        if (
            ! RateLimiter::tooManyAttempts($emailKey, self::MAX_LOGIN_ATTEMPTS)
            && ! RateLimiter::tooManyAttempts($ipKey, self::MAX_LOGIN_ATTEMPTS_PER_IP)
        ) {
            return;
        }

        $seconds = max(
            RateLimiter::availableIn($emailKey),
            RateLimiter::availableIn($ipKey),
        );

        $minutes = max(1, (int) ceil($seconds / 60));

        throw ValidationException::withMessages([
            'email' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam '.$minutes.' menit.',
        ]);
    }

    /**
     * Kunci rate limiter gabungan alamat email dan IP percobaan masuk.
     */
    private function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower($request->string('email').'|'.$request->ip()));
    }

    /**
     * Kunci rate limiter khusus IP untuk mencegah percobaan lintas akun.
     */
    private function ipThrottleKey(Request $request): string
    {
        return 'login-ip|'.$request->ip();
    }

    /**
     * Akhiri sesi autentikasi dan bersihkan data sesi.
     */
    private function endSession(Request $request): void
    {
        $user = Auth::user();

        // Clear the tab session cache on logout (hanya super_admin)
        if ($user && $user->active_tab_id && $user->role === 'super_admin') {
            Cache::forget('user_tab_session_'.$user->getKey());
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * Generate unique tab identifier for single session tracking.
     */
    private function generateTabId(User $user, Request $request): string
    {
        $agent = $request->userAgent() ?? 'unknown';
        $ip = $request->ip();

        // Create a hash based on user identifier + IP + user agent + random salt
        $uniqueString = $user->getKey().'|'.$ip.'|'.$agent.microtime(true);

        return hash('sha256', $uniqueString);
    }
}
