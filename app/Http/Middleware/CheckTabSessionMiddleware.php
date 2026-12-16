<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;

class CheckTabSessionMiddleware
{
    /**
     * Handle an incoming request.
     *
 * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Hanya cek untuk super_admin, lewati role admin/guest sepenuhnya
        if (!$user || $user->role !== 'super_admin') {
            return $next($request);
        }

        // Pastikan user memiliki active_tab_id
        if (!$user->active_tab_id) {
            return $next($request);
        }

        // Ambil tab_id dari cache (diupdate setiap heartbeat dari JS)
        $cachedTabId = Cache::get('user_tab_session_'.$user->getKey());

        // Ambil tab_id dari session saat ini
        $sessionTabId = $request->session()->get('active_tab_id');

        // Jika tidak ada cached tab_id (kasus pertama kali atau setelah logout),
        // simpan session tab_id ke cache dan lanjutkan
        if (!$cachedTabId) {
            Cache::forever('user_tab_session_'.$user->getKey(), $sessionTabId);
            return $next($request);
        }

        // Jika tab_id dari cache berbeda dengan session saat ini,
        // berarti user telah logout atau sesi telah berubah di tab lain -> logout
        if ($cachedTabId !== $sessionTabId) {
            Auth::logout();
            Cache::forget('user_tab_session_'.$user->getKey());
            return $next($request);
        }

        // Tab_id sama -> perbarui cache untuk keep-alive
        Cache::forever('user_tab_session_'.$user->getKey(), $sessionTabId);

        return $next($request);
    }
}