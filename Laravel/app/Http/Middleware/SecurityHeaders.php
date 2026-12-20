<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $r = $next($request);
        $h = $r->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        if (!$request->is('Call') && !$request->is('Call/*')) $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        if ($request->isSecure()) $h->set('Strict-Transport-Security', 'max-age=31536000');
        // camera / microphone: calls and voice messages
        $h->set('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=()');
        // no plugins, no <base> hijacking, forms only post to this site; framing as X-Frame-Options (the call page may be embedded)
        if (!$h->has('Content-Security-Policy')) {
            $csp = "base-uri 'self'; object-src 'none'; form-action 'self'";
            if (!$request->is('Call') && !$request->is('Call/*')) $csp .= "; frame-ancestors 'self'";
            $h->set('Content-Security-Policy', $csp);
        }
        $h->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        // do not advertise the PHP version
        $h->remove('X-Powered-By');
        if (function_exists('header_remove')) @header_remove('X-Powered-By');
        // account / admin / API pages stay out of search results
        if (\App\Support\Seo::isPrivate($request->path()) || $r->getStatusCode() >= 400) $h->set('X-Robots-Tag', 'noindex, nofollow');
        return $r;
    }
}
