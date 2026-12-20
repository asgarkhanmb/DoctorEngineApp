<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Site texts in az / en / ru / tr (port of Localization/L.cs).
 *   L::t('nav.home')          — key: strings.json (4 languages by hand)
 *   L::t('Rezervasiya et')     — Azerbaijani text: ui.{en,ru,tr}.json + content.*.json (hand translations)
 *   L::t($model->Name)         — DB text: ContentTranslations (AI), else shown in Azerbaijani
 *   L::t('{0} dəqiqə', $n)     — {0}, {1} placeholders
 * Language: "de_lang" cookie; /Admin always az; /api also Accept-Language.
 */
final class L
{
    public const COOKIE = 'de_lang';
    public const DEFAULT = 'az';
    public const LANGUAGES = ['az' => 'Azərbaycanca', 'en' => 'English', 'ru' => 'Русский', 'tr' => 'Türkçe'];

    private static string $lang = self::DEFAULT;
    private static ?array $strings = null;
    private static array $json = [];
    private static array $db = [];

    public static function isSupported(?string $code): bool { return $code !== null && isset(self::LANGUAGES[$code]); }

    public static function lang(): string { return self::$lang; }

    public static function set(string $code): void
    {
        self::$lang = self::isSupported($code) ? $code : self::DEFAULT;
        app()->setLocale(self::$lang);
    }

    /** Language of the current request (cookie / Accept-Language for /api / az for /Admin). */
    public static function apply(\Illuminate\Http\Request $r): void
    {
        $path = '/' . ltrim($r->path(), '/');
        $code = null;
        if (!str_starts_with($path, '/Admin')) {
            $code = $r->cookie(self::COOKIE) ?? ($_COOKIE[self::COOKIE] ?? null);
            if (!self::isSupported($code) && str_starts_with($path, '/api')) {
                foreach ($r->getLanguages() as $l) {
                    $c = strtolower(explode('_', str_replace('-', '_', $l))[0]);
                    if (self::isSupported($c)) { $code = $c; break; }
                }
            }
        }
        self::set(self::isSupported($code) ? $code : self::DEFAULT);
    }

    private static function index(?string $lang = null): int
    {
        return match ($lang ?? self::$lang) { 'en' => 1, 'ru' => 2, 'tr' => 3, default => 0 };
    }

    public static function strings(): array
    {
        return self::$strings ??= json_decode(file_get_contents(resource_path('lang-json/strings.json')), true);
    }

    /** ui.*.json + content.*.json (ui wins) — or js.*.json */
    public static function json(string $prefix, string $lang): array
    {
        $k = "$prefix.$lang";
        if (isset(self::$json[$k])) return self::$json[$k];
        $read = function (string $p) use ($lang) {
            $f = resource_path("lang-json/$p.$lang.json");
            return is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : [];
        };
        $d = $read($prefix);
        if ($prefix === 'ui') $d += $read('content');
        return self::$json[$k] = $d;
    }

    /** AI translations of DB content (ContentTranslations), loaded once per request and language. */
    private static function dbTranslations(string $lang): array
    {
        if (isset(self::$db[$lang])) return self::$db[$lang];
        try {
            $rows = \Illuminate\Support\Facades\Cache::remember("de.ct.$lang", 300, fn () =>
                DB::table('ContentTranslations')->where('Lang', $lang)->pluck('Value', 'Source')->all());
        } catch (\Throwable) { $rows = []; }
        return self::$db[$lang] = $rows;
    }

    public static function t(?string $text, ...$args): string
    {
        if ($text === null || $text === '') return (string)$text;
        $s = self::raw($text);
        return $args ? self::format($s, $args) : $s;
    }

    private static function raw(string $text): string
    {
        $strings = self::strings();
        if (isset($strings[$text])) {
            $v = $strings[$text][self::index()] ?? '';
            return $v === '' ? $strings[$text][0] : $v;
        }
        $lang = self::$lang;
        if ($lang === self::DEFAULT) return $text;
        $ui = self::json('ui', $lang);
        if (isset($ui[$text])) return $ui[$text];
        $db = self::dbTranslations($lang);
        if (isset($db[$text])) return $db[$text];
        ContentTranslator::request($text);
        return $text;
    }

    /** "{0} xidmət" style (C# string.Format, also {0:00}). */
    public static function format(string $format, array $args): string
    {
        return preg_replace_callback('/\{(\d+)(?::([^}]*))?\}/', function ($m) use ($args) {
            $v = $args[(int)$m[1]] ?? $m[0];
            if (isset($m[2]) && $m[2] !== '' && is_numeric($v) && preg_match('/^0+$/', $m[2])) return str_pad((string)$v, strlen($m[2]), '0', STR_PAD_LEFT);
            return (string)$v;
        }, $format);
    }

    /** Sentence with links: translation is HTML-encoded, {0}.. get the (trusted) HTML pieces. */
    public static function html(string $text, ...$htmlArgs): \Illuminate\Support\HtmlString
    {
        $enc = e(self::t($text));
        return new \Illuminate\Support\HtmlString(self::format($enc, $htmlArgs));
    }

    /** Every UI string for JS: keyed strings + az→lang maps (az: keyed strings only). */
    public static function allStrings(string $lang): array
    {
        if (!self::isSupported($lang)) $lang = self::DEFAULT;
        $i = self::index($lang);
        $r = [];
        foreach (self::strings() as $k => $v) $r[$k] = ($v[$i] ?? '') === '' ? $v[0] : $v[$i];
        if ($lang !== self::DEFAULT) $r += self::json('ui', $lang) + self::json('js', $lang);
        return $r;
    }

    public static function jsStrings(string $lang): array { return $lang === self::DEFAULT ? [] : self::json('js', $lang); }

    public static function jsVersion(): string
    {
        $h = '';
        foreach (['en', 'ru', 'tr'] as $l) {
            $f = resource_path("lang-json/js.$l.json");
            $h .= is_file($f) ? filemtime($f) : '';
        }
        return substr(sha1($h), 0, 12);
    }

    /** Month names for dates ("15 noyabr" / "15 November"). */
    public static function months(): array
    {
        return match (self::$lang) {
            'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            'ru' => ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'],
            'tr' => ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'],
            default => ['yanvar', 'fevral', 'mart', 'aprel', 'may', 'iyun', 'iyul', 'avqust', 'sentyabr', 'oktyabr', 'noyabr', 'dekabr'],
        };
    }

    /** "15 noyabr 2026" */
    public static function date($d, bool $year = true): string
    {
        $t = $d instanceof \DateTimeInterface ? $d : new \DateTime((string)$d);
        return $t->format('j') . ' ' . self::months()[(int)$t->format('n') - 1] . ($year ? ' ' . $t->format('Y') : '');
    }
}
