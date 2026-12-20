<?php
namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;

/**
 * CSRF like ASP.NET's antiforgery: forms post "__RequestVerificationToken", fetch() sends the
 * "RequestVerificationToken" header (the site JS was written for ASP.NET and is kept as it is).
 */
class VerifyCsrf extends ValidateCsrfToken
{
    // hub/* (live connection) is checked too: public/js/signalr-poll.js sends the token in the header (navigator.sendBeacon: form field)
    protected $except = [];

    protected function getTokenFromRequest($request)
    {
        return $request->input('__RequestVerificationToken')
            ?: $request->input('_token')
            ?: $request->header('RequestVerificationToken')
            ?: $request->header('X-CSRF-TOKEN')
            ?: parent::getTokenFromRequest($request);
    }

    protected function addCookieToResponse($request, $response)
    {
        return $response;   // no XSRF-TOKEN cookie: the token is in the page
    }
}
