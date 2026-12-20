<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Background jobs without a server cron: after a web response, at most once a minute
 * (repair reminders, AI content translation, old hub events / connections cleanup).
 * When a real cron runs `php artisan schedule:run`, it marks storage/framework/cron.last and this steps aside.
 */
final class WebCron
{
    public static function tick(): void
    {
        ContentTranslator::flush();
        $last = storage_path('framework/cron.last');
        if (is_file($last) && filemtime($last) > time() - 180) return;
        if (!Cache::add('de.webcron', 1, 60)) return;
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        self::runAll();
    }

    public static function runAll(): void
    {
        foreach ([[Hub::class, 'cleanup'], [\App\Hubs\CallHub::class, 'cleanup'], [Reminders::class, 'run'], [ContentTranslator::class, 'run']] as $job) {
            try { $job(); } catch (\Throwable $e) { report($e); }
        }
    }
}
