<?php

namespace App;

use App\Enums\LoginApprovalStatus;
use App\Models\LoginApprovalSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LoginApprovalManager
{
    /**
     * Masa berlaku tautan persetujuan login dalam menit.
     */
    public const EXPIRES_IN_MINUTES = 10;

    /**
     * Panjang token acak untuk tautan persetujuan login.
     */
    private const TOKEN_LENGTH = 64;

    /**
     * Kelola pembuatan dan penggunaan sesi persetujuan login.
     */
    public function __construct(private readonly EmailOtpManager $emailOtp) {}

    /**
     * Buat sesi persetujuan baru dan batalkan sesi pending sebelumnya.
     *
     * @return array{session: LoginApprovalSession, token: string}
     */
    public function start(User $user, Request $request): array
    {
        $user->loginApprovalSessions()
            ->where('status', LoginApprovalStatus::Pending->value)
            ->update(['status' => LoginApprovalStatus::Expired->value]);

        $token = Str::random(self::TOKEN_LENGTH);

        $session = $user->loginApprovalSessions()->create([
            'token_hash' => $this->hashToken($token),
            'status' => LoginApprovalStatus::Pending,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000),
            'remember' => $request->boolean('remember'),
            'expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES),
        ]);

        $this->emailOtp->forget($user, EmailOtpManager::PURPOSE_LOGIN);

        return ['session' => $session, 'token' => $token];
    }

    /**
     * Cari sesi persetujuan berdasarkan token teks biasa.
     */
    public function findByToken(string $token): ?LoginApprovalSession
    {
        return LoginApprovalSession::query()
            ->with('user')
            ->where('token_hash', $this->hashToken($token))
            ->first();
    }

    /**
     * Setujui sesi lalu kirim kode OTP baru ke email pengguna.
     */
    public function approve(LoginApprovalSession $session): bool
    {
        if (! $session->isPending() || $session->isExpired()) {
            return false;
        }

        $this->emailOtp->send($session->user, EmailOtpManager::PURPOSE_LOGIN);

        $session->forceFill([
            'status' => LoginApprovalStatus::Approved,
            'approved_at' => now(),
        ])->save();

        return true;
    }

    /**
     * Batalkan sesi persetujuan dan hapus token yang terkait.
     */
    public function reject(LoginApprovalSession $session): void
    {
        $this->emailOtp->forget($session->user, EmailOtpManager::PURPOSE_LOGIN);

        $session->delete();
    }

    /**
     * Tandai sesi pending sebagai kedaluwarsa.
     */
    public function expire(LoginApprovalSession $session): void
    {
        if (! $session->isPending()) {
            return;
        }

        $session->forceFill([
            'status' => LoginApprovalStatus::Expired,
        ])->save();
    }

    /**
     * Sidik token agar token asli tidak pernah disimpan di database.
     */
    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
