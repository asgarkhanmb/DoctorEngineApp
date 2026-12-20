<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * AI translation of DB content (port of ContentTranslationWorker): texts shown in en/ru/tr that have no
 * translation yet are queued; WebCron translates a batch with the AI (AI_API_KEY) into ContentTranslations.
 * Without a key nothing happens — the Azerbaijani text is shown.
 */
final class ContentTranslator
{
    private static array $pending = [];

    public static function needsTranslation(?string $s): bool
    {
        if ($s === null) return false;
        $s = trim($s);
        return mb_strlen($s) >= 2 && mb_strlen($s) <= 4000 && preg_match('/\p{L}/u', $s) && !preg_match('#^(https?://|/|[\w.-]+@)#', $s);
    }

    public static function request(string $text): void
    {
        if (!config('services.ai.key') || !self::needsTranslation($text)) return;
        self::$pending[$text] = true;
    }

    /** End of request: remember the texts for the next WebCron run. */
    public static function flush(): void
    {
        if (!self::$pending) return;
        $q = Cache::get('de.ct.queue', []);
        foreach (array_keys(self::$pending) as $t) $q[$t] = true;
        Cache::put('de.ct.queue', array_slice($q, -300, null, true), 86400);
        self::$pending = [];
    }

    /** One batch: up to ~3000 characters into en, ru, tr. */
    public static function run(): void
    {
        if (!config('services.ai.key')) return;
        $q = Cache::get('de.ct.queue', []);
        if (!$q) return;
        $batch = []; $len = 0;
        foreach (array_keys($q) as $t) {
            if ($len + mb_strlen($t) > 3000 && $batch) break;
            $batch[] = $t; $len += mb_strlen($t);
        }
        foreach (['en' => 'English', 'ru' => 'Russian', 'tr' => 'Turkish'] as $lang => $name) {
            $have = DB::table('ContentTranslations')->where('Lang', $lang)->whereIn('Source', $batch)->pluck('Source')->all();
            $todo = array_values(array_diff($batch, $have));
            if (!$todo) continue;
            $out = Ai::translate($todo, $name);
            if ($out === null) return;   // AI error: try again later
            foreach ($todo as $i => $src) {
                $v = trim((string)($out[$i] ?? ''));
                if ($v === '') continue;
                DB::table('ContentTranslations')->insertOrIgnore([
                    'SourceHash' => strtoupper(hash('sha256', $src)), 'Lang' => $lang, 'Source' => $src, 'Value' => $v, 'CreatedDate' => gmdate('Y-m-d H:i:s'),
                ]);
            }
            Cache::forget("de.ct.$lang");
        }
        foreach ($batch as $t) unset($q[$t]);
        Cache::put('de.ct.queue', $q, 86400);
    }
}
