<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class HttpOnlyXsrfCookie
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is('*')) {
            $response->cookie('XSRF-TOKEN', $request->cookies->get('XSRF-TOKEN'), [
                'path' => '/',
                'secure' => true,
                'httpOnly' => true,
                'samesite' => 'strict',
                'duration' => 60 * 24,
            ]);
        }

        return $response;
    }
}
