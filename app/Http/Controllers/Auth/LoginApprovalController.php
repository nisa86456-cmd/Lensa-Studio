<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\LoginApprovalManager;
use App\Models\LoginApprovalSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginApprovalController extends Controller
{
    /**
     * Kunci sesi untuk sesi persetujuan login yang sedang berjalan.
     */
    private const PENDING_APPROVAL_KEY = 'two_factor.approval_id';

    /**
     * Kunci sesi untuk pengguna yang menunggu persetujuan login.
     */
    private const PENDING_USER_KEY = 'two_factor.user_id';

    private const PENDING_REMEMBER_KEY = 'two_factor.remember';

    private const PENDING_EXPIRES_KEY = 'two_factor.expires_at';

    /**
     * Kelola validasi dan penggunaan sesi persetujuan login.
     */
    public function __construct(private readonly LoginApprovalManager $approvals) {}

    /**
     * Tampilkan konfirmasi sebelum menyetujui percobaan login.
     */
    public function confirmApprove(string $token): RedirectResponse|View
    {
        $session = $this->findActionableSession($token);

        if ($session instanceof RedirectResponse) {
            return $session;
        }

        if ($session->isApproved()) {
            return view('auth.login-approved', [
                'email' => $session->user->email,
            ]);
        }

        return $this->confirmationView($session, $token, 'approve');
    }

    /**
     * Setujui percobaan login lalu kirim kode OTP baru.
     */
    public function approve(string $token): RedirectResponse|View
    {
        $session = $this->findActionableSession($token);

        if ($session instanceof RedirectResponse) {
            return $session;
        }

        if (! $session->isApproved()) {
            $this->approvals->approve($session);
        }

        return view('auth.login-approved', [
            'email' => $session->user->email,
        ]);
    }

    /**
     * Tampilkan konfirmasi sebelum membatalkan percobaan login.
     */
    public function confirmReject(string $token): RedirectResponse|View
    {
        $session = $this->findActionableSession($token);

        if ($session instanceof RedirectResponse) {
            return $session;
        }

        return $this->confirmationView($session, $token, 'reject');
    }

    /**
     * Batalkan percobaan login dan hapus sesi/token persetujuan.
     */
    public function reject(Request $request, string $token): RedirectResponse
    {
        $session = $this->approvals->findByToken($token);

        if ($session !== null) {
            $belongsToCurrentSession = $this->belongsToCurrentSession($request, $session);

            $this->approvals->reject($session);

            if ($belongsToCurrentSession) {
                $this->clearPendingSession($request);
            }
        }

        return redirect()
            ->route('login')
            ->with('warning', 'Percobaan login dibatalkan karena Anda menyatakan bukan pelaku login. Jika Anda merasa tidak melakukan login, segera ganti kata sandi akun Anda.');
    }

    /**
     * Cari sesi yang masih dapat ditindaklanjuti atau kembalikan redirect.
     */
    private function findActionableSession(string $token): LoginApprovalSession|RedirectResponse
    {
        $session = $this->approvals->findByToken($token);

        if ($session === null) {
            return $this->invalidToken('Tautan persetujuan login tidak valid atau sudah digunakan.');
        }

        if ($session->isExpired()) {
            $this->approvals->expire($session);

            return $this->invalidToken('Tautan persetujuan login sudah kedaluwarsa. Silakan masuk kembali.');
        }

        return $session;
    }

    /**
     * Bangun halaman konfirmasi aksi persetujuan login.
     */
    private function confirmationView(LoginApprovalSession $session, string $token, string $action): View
    {
        return view('auth.login-approval-confirm', [
            'action' => $action,
            'token' => $token,
            'email' => $session->user->email,
            'attemptedAt' => $session->created_at,
            'ipAddress' => $session->ip_address,
            'userAgent' => $session->user_agent,
            'expiresInMinutes' => LoginApprovalManager::EXPIRES_IN_MINUTES,
        ]);
    }

    /**
     * Apakah tautan dibuka dari perangkat yang memulai percobaan login.
     */
    private function belongsToCurrentSession(Request $request, LoginApprovalSession $session): bool
    {
        return (int) $request->session()->get(self::PENDING_APPROVAL_KEY) === $session->getKey()
            && (int) $request->session()->get(self::PENDING_USER_KEY) === $session->user_id;
    }

    /**
     * Hapus data sesi percobaan login yang tertunda.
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
     * Kembalikan pengguna ke halaman login dengan peringatan keamanan.
     */
    private function invalidToken(string $message): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->with('warning', $message);
    }
}
