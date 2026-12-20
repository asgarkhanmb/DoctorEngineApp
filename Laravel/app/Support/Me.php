<?php
namespace App\Support;

use Illuminate\Support\Facades\Cookie;

/**
 * The signed-in user of the current request (session; "remember me" = signed 14-day cookie).
 * The SecurityStamp is checked on every request: after a password / role change other sessions are logged out.
 */
final class Me
{
    public const REMEMBER = 'de_auth';
    private static ?object $user = null;
    private static bool $loaded = false;
    private static ?array $roles = null;

    public static function user(): ?object
    {
        if (self::$loaded) return self::$user;
        self::$loaded = true;
        $s = session();
        $id = $s->get('uid');
        $stamp = $s->get('ustamp');
        if (!$id) {
            [$id, $stamp] = self::fromRememberCookie();
            if ($id) { $s->put('uid', $id); $s->put('ustamp', $stamp); }
        }
        if (!$id) return null;
        $u = Identity::findById($id);
        if (!$u || $u->SecurityStamp !== $stamp || Identity::isLockedOut($u)) {
            self::logout();
            return null;
        }
        return self::$user = $u;
    }

    public static function id(): ?string { return self::user()?->Id; }
    public static function name(): ?string { return self::user()?->UserName; }
    public static function check(): bool { return self::user() !== null; }

    public static function roles(): array
    {
        if (self::$roles !== null) return self::$roles;
        $u = self::user();
        return self::$roles = $u ? Identity::roles($u->Id) : [];
    }

    public static function isAdmin(): bool { return in_array('Admin', self::roles(), true); }

    public static function login(object $u, bool $remember = false): void
    {
        $s = session();
        $s->regenerate(true);
        $s->put('uid', $u->Id);
        $s->put('ustamp', $u->SecurityStamp);
        self::$user = $u; self::$loaded = true; self::$roles = null;
        if ($remember) {
            $exp = time() + 14 * 86400;
            $v = "{$u->Id}|{$u->SecurityStamp}|$exp";
            Cookie::queue(Cookie::make(self::REMEMBER, $v . '|' . hash_hmac('sha256', $v, config('app.key')), 14 * 1440, '/', null, null, true, false, 'lax'));
        }
    }

    /** After the user's own stamp changed (password change): keep this session signed in. */
    public static function refresh(): void
    {
        $id = session('uid');
        $u = $id ? Identity::findById($id) : null;
        if (!$u) return;
        session()->put('ustamp', $u->SecurityStamp);
        self::$user = $u; self::$loaded = true; self::$roles = null;
        if (request()->cookie(self::REMEMBER)) self::login($u, true);
    }

    public static function logout(): void
    {
        $s = session();
        $s->forget(['uid', 'ustamp']);
        $s->regenerate(true);
        Cookie::queue(Cookie::forget(self::REMEMBER));
        self::$user = null; self::$roles = null; self::$loaded = true;
    }

    private static function fromRememberCookie(): array
    {
        $c = request()->cookie(self::REMEMBER);
        if (!$c || substr_count($c, '|') !== 3) return [null, null];
        [$id, $stamp, $exp, $sig] = explode('|', $c);
        if ((int)$exp < time() || !hash_equals(hash_hmac('sha256', "$id|$stamp|$exp", config('app.key')), $sig)) return [null, null];
        return [$id, $stamp];
    }

    /** For tests / CLI. */
    public static function reset(): void { self::$user = null; self::$loaded = false; self::$roles = null; }
}
