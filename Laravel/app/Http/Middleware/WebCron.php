<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Hostinger has no cron over SSH: background jobs run after a web response (see App\Support\WebCron). */
class WebCron
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        \App\Support\WebCron::tick();
    }
}
