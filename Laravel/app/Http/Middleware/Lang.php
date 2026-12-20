<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Request language: "de_lang" cookie (/Admin always az, /api also Accept-Language); ?lang=xx sets it. */
class Lang
{
    public function handle(Request $request, Closure $next)
    {
        $q = $request->query('lang');
        if (is_string($q) && \App\Support\L::isSupported($q) && $request->isMethod('GET') && !$request->is('Language/*')) {
            $_COOKIE[\App\Support\L::COOKIE] = $q;
            $request->cookies->set(\App\Support\L::COOKIE, $q);
            \Illuminate\Support\Facades\Cookie::queue(cookie(\App\Support\L::COOKIE, $q, 525600, '/', null, null, false, false, 'lax'));
        }
        \App\Support\L::apply($request);
        return $next($request);
    }
}
