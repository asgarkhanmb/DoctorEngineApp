<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Login / register / forms: 20 requests per minute per IP (shared mobile IPs — CGNAT — need room). */
class AuthThrottle
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET')) return $next($request);
        $key = 'auth:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $msg = \App\Support\L::t('Çox sayda cəhd. Bir dəqiqə gözləyib yenidən cəhd edin.');
            if (\App\Http\Controllers\ErrorController::wantsJson($request)) return response()->json(['error' => $msg, 'code' => 429], 429);
            return \App\Http\Controllers\ErrorController::page(429, $request);
        }
        RateLimiter::hit($key, 60);
        return $next($request);
    }
}
