<?php

namespace App;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class EmailOtpManager
{
    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_SETUP = 'setup';

    /**
     * Masa berlaku kode OTP dalam menit.
     */
    private const EXPIRES_IN_MINUTES = 5;

    /**
     * Batas salah memasukkan kode untuk satu OTP.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * Buat, simpan, dan kirim kode OTP ke alamat email pengguna.
     */
    public function send(User $user, string $purpose): string
    {
        $code = (string) random_int(100000, 999999);
        $key = $this->cacheKey($user, $purpose);

        Cache::put($key, [
            'code' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES)->getTimestamp(),
        ], now()->addMinutes(self::EXPIRES_IN_MINUTES));

        $user->notify(new EmailOtpNotification($code, self::EXPIRES_IN_MINUTES));

        return $code;
    }

    /**
     * Verifikasi kode OTP lalu hapus agar tidak dapat dipakai ulang.
     */
    public function verify(User $user, string $purpose, string $code): bool
    {
        $key = $this->cacheKey($user, $purpose);
        $record = Cache::get($key);

        if (! is_array($record) || ! isset($record['code'], $record['attempts'], $record['expires_at'])) {
            return false;
        }

        if ((int) $record['expires_at'] < now()->getTimestamp() || (int) $record['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            return false;
        }

        if (! Hash::check($code, (string) $record['code'])) {
            $record['attempts'] = (int) $record['attempts'] + 1;
            Cache::put($key, $record, now()->addMinutes(self::EXPIRES_IN_MINUTES));

            return false;
        }

        Cache::forget($key);

        return true;
    }

    /**
     * Hapus kode OTP yang sedang berjalan.
     */
    public function forget(User $user, string $purpose): void
    {
        Cache::forget($this->cacheKey($user, $purpose));
    }

    /**
     * Kunci cache unik untuk setiap pengguna dan tujuan OTP.
     */
    private function cacheKey(User $user, string $purpose): string
    {
        return 'email-otp:'.$purpose.':'.$user->getKey();
    }
}
