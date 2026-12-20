<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        then: function () {
            \Illuminate\Support\Facades\Route::middleware('web')->group(base_path('routes/admin.php'));
            \Illuminate\Support\Facades\Route::middleware('web')->group(base_path('routes/api.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['de_lang']);
        // Hostinger (LiteSpeed) / Cloudflare: real client IP and https
        $middleware->trustProxies(at: '*');
        // CSRF: the old ASP.NET forms/JS send "__RequestVerificationToken" (field) or "RequestVerificationToken" (header)
        $middleware->web(replace: [
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class => \App\Http\Middleware\VerifyCsrf::class,
        ]);
        $middleware->web(append: [\App\Http\Middleware\Lang::class, \App\Http\Middleware\WebCron::class]);
        $middleware->alias([
            'auth.de' => \App\Http\Middleware\RequireLogin::class,
            'admin' => \App\Http\Middleware\RequireAdmin::class,
            'throttle.auth' => \App\Http\Middleware\AuthThrottle::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // hub payloads (WebRTC SDP / ICE) must arrive byte-for-byte: trimming drops the SDP's final CRLF
        $middleware->trimStrings(except: [fn (Request $r) => $r->is('hub/*')]);
        $middleware->convertEmptyStringsToNull(except: [fn (Request $r) => $r->is('hub/*')]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, Request $r) {
            return \App\Http\Controllers\ErrorController::render($e, $r);
        });
    })->create();
