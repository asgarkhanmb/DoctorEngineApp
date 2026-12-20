<?php
// Small helpers for Blade views (the Razor views used L.T, asp-append-version, @Html.AntiForgeryToken() ...).

use App\Support\L;
use App\Support\Site;

if (!function_exists('t')) {
    /** L.T(...) */
    function t(?string $text, ...$args): string { return L::t($text, ...$args); }
}

if (!function_exists('lh')) {
    /** L.Html(...) — translated sentence with trusted HTML pieces. */
    function lh(string $text, ...$html): \Illuminate\Support\HtmlString { return L::html($text, ...$html); }
}

if (!function_exists('av')) {
    /** asp-append-version="true": /css/site.css?v=<hash of the file time> */
    function av(string $path): string
    {
        static $cache = [];
        if (isset($cache[$path])) return $cache[$path];
        $f = public_path(ltrim(parse_url($path, PHP_URL_PATH), '/'));
        $v = is_file($f) ? substr(md5((string)filemtime($f)), 0, 10) : '';
        return $cache[$path] = $v ? $path . (str_contains($path, '?') ? '&' : '?') . 'v=' . $v : $path;
    }
}

if (!function_exists('af')) {
    /** @Html.AntiForgeryToken() */
    function af(): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString('<input name="__RequestVerificationToken" type="hidden" value="' . e(csrf_token()) . '" />');
    }
}

if (!function_exists('site')) {
    /** Site settings row (name, logo). */
    function site(): object { return Site::settings(); }
}

if (!function_exists('contact')) {
    function contact(): ?object { return Site::contact(); }
}

if (!function_exists('me')) {
    function me(): ?object { return \App\Support\Me::user(); }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool { return \App\Support\Me::isAdmin(); }
}

if (!function_exists('ctrl')) {
    /** Current MVC "controller" (first path segment, "Home" for /); in /Admin the second one. */
    function ctrl(): string
    {
        $seg = explode('/', trim(request()->path(), '/'));
        if (($seg[0] ?? '') === 'Admin') return $seg[1] ?? 'Dashboard';
        return ($seg[0] ?? '') === '' ? 'Home' : $seg[0];
    }
}

if (!function_exists('act')) {
    /** class="active" helper: act('Home') → 'active' when the current controller is one of the names. */
    function act(string ...$names): string
    {
        return in_array(strtolower(ctrl()), array_map('strtolower', $names), true) ? 'active' : '';
    }
}

if (!function_exists('aria_cur')) {
    function aria_cur(string ...$names): string
    {
        return act(...$names) ? 'aria-current="page"' : '';
    }
}

if (!function_exists('fmt')) {
    /** DateTime.ToString(...) for the formats the views use, from a DB value ("Y-m-d H:i:s"). */
    function fmt($value, string $format = 'd.m.Y'): string
    {
        if ($value === null || $value === '') return '';
        try { return (new DateTime((string)$value))->format($format); } catch (\Throwable) { return (string)$value; }
    }
}

if (!function_exists('json_attr')) {
    /** JSON for data-* attributes / inline scripts. */
    function json_attr($value): string { return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); }
}

if (!function_exists('field_error')) {
    /** asp-validation-for: first error of a field from the session's validation bag. */
    function field_error(string $key): string
    {
        $errors = session('errors');
        return $errors ? (string)$errors->first($key) : '';
    }
}

if (!function_exists('summary_errors')) {
    /** asp-validation-summary="ModelOnly": errors added with the "_" key. */
    function summary_errors(): array
    {
        $errors = session('errors');
        return $errors ? $errors->get('_') : [];
    }
}

if (!function_exists('now_az')) {
    /** AzTime.Now (Baku time, UTC+4) as "Y-m-d H:i:s". */
    function now_az(): string { return (new DateTime('now', new DateTimeZone('Asia/Baku')))->format('Y-m-d H:i:s'); }
}

if (!function_exists('ve')) {
    /** <span asp-validation-for="X">: ASP.NET's markup so the existing CSS styles it. */
    function ve(string $key): \Illuminate\Support\HtmlString
    {
        $m = field_error($key);
        return new \Illuminate\Support\HtmlString($m === ''
            ? '<span class="field-validation-valid" data-valmsg-for="' . e(str_replace('_', '.', $key)) . '"></span>'
            : '<span class="field-validation-error" data-valmsg-for="' . e(str_replace('_', '.', $key)) . '">' . e($m) . '</span>');
    }
}

if (!function_exists('vsum')) {
    /** <div asp-validation-summary="ModelOnly">. */
    function vsum(): \Illuminate\Support\HtmlString
    {
        $list = summary_errors();
        if (!$list) return new \Illuminate\Support\HtmlString('<div class="validation-summary-valid" data-valmsg-summary="true" role="alert"><ul><li style="display:none"></li></ul></div>');
        $li = implode('', array_map(fn ($x) => '<li>' . e($x) . '</li>', $list));
        return new \Illuminate\Support\HtmlString('<div class="validation-summary-errors" data-valmsg-summary="true" role="alert"><ul>' . $li . '</ul></div>');
    }
}

if (!function_exists('send_mail')) {
    /** EmailService.SendAsync (HTML). false (and a log line) when sending failed. */
    function send_mail(?string $to, string $subject, string $html): bool
    {
        if (!$to || trim($to) === '') return false;
        try {
            \Illuminate\Support\Facades\Mail::html($html, fn ($m) => $m->to($to)->subject($subject));
            return true;
        } catch (\Throwable $e) {
            logger()->error("E-mail not sent: $subject → $to: " . $e->getMessage());
            return false;
        }
    }
}
