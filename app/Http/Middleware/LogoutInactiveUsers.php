<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LogoutInactiveUsers
{
    /**
     * Keluarkan pengguna yang tidak aktif melebihi batas waktu sesi,
     * misalnya ketika komputer tertidur atau dashboard ditinggalkan.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $lastActivity = (int) $request->session()->get('last_activity_at', 0);
        $idleTimeout = (int) config('session.idle_timeout');

        if ($lastActivity > 0 && $idleTimeout > 0 && now()->getTimestamp() - $lastActivity > $idleTimeout) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('session.locked')
                ->with('status', 'Sesi Anda berakhir otomatis karena tidak ada aktivitas selama '
                    .$this->idleTimeoutLabel().'. Silakan masuk kembali.');
        }

        $request->session()->put('last_activity_at', now()->getTimestamp());

        return $next($request);
    }

    /**
     * Label batas waktu idle dalam bahasa Indonesia untuk pesan sesi berakhir.
     */
    private function idleTimeoutLabel(): string
    {
        $seconds = (int) config('session.idle_timeout');

        if ($seconds >= 60 && $seconds % 60 === 0) {
            return (int) ($seconds / 60).' menit';
        }

        return $seconds.' detik';
    }
}
