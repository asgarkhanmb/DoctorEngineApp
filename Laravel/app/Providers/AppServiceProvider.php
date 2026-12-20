<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Anti-spam / anti-flood limits (route middleware "throttle:<name>"). Per IP for guests, per user when logged in.
        // Mobile operators put many people behind one IP (CGNAT), so the per-minute numbers leave room for real users.
        $who = fn (Request $r) => \App\Support\Me::id() ?: $r->ip();
        RateLimiter::for('forms', fn (Request $r) => [           // reservation, contact message
            Limit::perMinute(6)->by('f:' . $r->ip()),
            Limit::perDay(60)->by('fd:' . $r->ip()),
        ]);
        RateLimiter::for('lookup', fn (Request $r) => Limit::perMinute(60)->by('l:' . $r->ip()));   // tracking / warranty codes
        RateLimiter::for('hub-connect', fn (Request $r) => Limit::perMinute(40)->by('hc:' . $r->ip()));
        RateLimiter::for('hub-invoke', fn (Request $r) => Limit::perMinute(600)->by('hi:' . $r->ip()));   // ICE candidates, typing
        RateLimiter::for('write', fn (Request $r) => Limit::perMinute(60)->by('w:' . $who($r)));       // chat, comments, reviews…
        RateLimiter::for('upload', fn (Request $r) => Limit::perMinute(20)->by('u:' . $who($r)));

        // SQLite: many short requests (polling) at once — WAL lets readers and the writer work together
        $c = DB::connection();
        if ($c->getDriverName() === 'sqlite') {
            try {
                $c->statement('PRAGMA journal_mode=WAL');
                $c->statement('PRAGMA busy_timeout=8000');
                $c->statement('PRAGMA synchronous=NORMAL');
            } catch (\Throwable) { /* read-only / not created yet */ }
        }
    }
}
