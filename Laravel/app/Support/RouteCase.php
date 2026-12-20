<?php
namespace App\Support;

/**
 * ASP.NET MVC routing was case-insensitive and "/Home/Index" == "/". Before Laravel routes the request,
 * the controller/action segments of the path are rewritten to their canonical casing.
 */
final class RouteCase
{
    private const WORDS = [
        'Home', 'Index', 'About', 'Service', 'Contact', 'SendMessage', 'Reservation', 'CreateReservation', 'Slots', 'Lookup', 'Status',
        'Assistant', 'Call', 'Chat', 'My', 'Language', 'Set', 'Js', 'Error', 'Account', 'Login', 'Logout', 'Register', 'VerifyEmail',
        'ConfirmEmail', 'ForgotPassword', 'ForgotPasswordConfirmation', 'ResetPassword', 'ResetPasswordConfirmation', 'Profile',
        'UpdateProfile', 'ChangeEmail', 'ConfirmEmailChange', 'ChangePassword', 'UploadAvatar', 'RemoveAvatar', 'AccessDenied',
        'ResendConfirmation', 'Admin', 'Dashboard', 'Category', 'ContactMessage', 'ContactPhone', 'Inform', 'Map', 'SiteSetting', 'Slider',
        'SubService', 'Technician', 'User', 'Warranty', 'Whatsapp', 'Create', 'Edit', 'Delete', 'DeleteConfirmed', 'Details', 'Detail',
        'Confirm', 'Reject', 'AddRole', 'RemoveRole', 'Print', 'Pdf', 'ToggleRole', 'Translations', 'Move',
    ];

    public static function normalize(): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $q = '';
        if (($p = strpos($uri, '?')) !== false) { $q = substr($uri, $p); $uri = substr($uri, 0, $p); }
        $first = strtolower(explode('/', ltrim($uri, '/'))[0] ?? '');
        // assets, uploads, APIs and hubs keep their path
        if (in_array($first, ['api', 'hub', 'uploads', 'css', 'js', 'lib', 'assets', 'img', 'images', 'fonts', 'favicon.ico', 'sw.js', 'manifest.json', 'track', 'warranty', 'reel'], true)) return;
        static $map = null;
        if ($map === null) { $map = []; foreach (self::WORDS as $w) $map[strtolower($w)] = $w; }
        $segs = explode('/', $uri);
        $changed = false;
        foreach ($segs as $i => $s) {
            if ($i > 3) break;   // only area/controller/action
            $c = $map[strtolower(rawurldecode($s))] ?? null;
            if ($c !== null && $c !== $s) { $segs[$i] = $c; $changed = true; }
        }
        // /Home, /Home/Index, /X/Index → / , /X
        $path = implode('/', $segs);
        $path2 = preg_replace(['~^/Home(/Index)?/?$~', '~^(/Admin)?(/[A-Za-z]+)/Index/?$~'], ['/', '$1$2'], $path);
        if ($path2 !== $path) { $path = $path2; $changed = true; }
        if ($changed) {
            $_SERVER['REQUEST_URI'] = $path . $q;
        }
    }
}
