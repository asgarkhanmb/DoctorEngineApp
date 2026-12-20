<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ASP.NET Core Identity on the same tables (AspNetUsers, AspNetRoles, AspNetUserRoles):
 * password hashes in the Identity v3 format, so the existing accounts keep their passwords.
 *   v3: 0x01 | prf (uint32 BE: 1=SHA256, 2=SHA512) | iterations | salt length | salt | subkey(32)
 */
final class Identity
{
    public const MAX_FAILED = 5;
    public const LOCKOUT_MINUTES = 15;

    public static function hash(string $password): string
    {
        $salt = random_bytes(16);
        $sub = hash_pbkdf2('sha512', $password, $salt, 100000, 32, true);
        return base64_encode("\x01" . pack('N3', 2, 100000, 16) . $salt . $sub);
    }

    public static function verify(string $password, ?string $stored): bool
    {
        $b = base64_decode((string)$stored, true);
        if ($b === false || strlen($b) < 13) return false;
        if ($b[0] === "\x00") {   // v2: PBKDF2-SHA1, 1000 rounds, 16-byte salt, 32-byte subkey
            if (strlen($b) !== 49) return false;
            return hash_equals(substr($b, 17), hash_pbkdf2('sha1', $password, substr($b, 1, 16), 1000, 32, true));
        }
        if ($b[0] !== "\x01") return false;
        ['p' => $prf, 'i' => $iter, 's' => $saltLen] = unpack('Np/Ni/Ns', substr($b, 1, 12));
        $algo = [0 => 'sha1', 1 => 'sha256', 2 => 'sha512'][$prf] ?? null;
        if (!$algo || $saltLen < 8 || strlen($b) < 13 + $saltLen + 16) return false;
        $salt = substr($b, 13, $saltLen);
        $sub = substr($b, 13 + $saltLen);
        return hash_equals($sub, hash_pbkdf2($algo, $password, $salt, $iter, strlen($sub), true));
    }

    /** Identity's password rules (min 6, non-alphanumeric, digit, lower, upper) — all failed rules, like Identity. */
    public static function passwordErrors(string $p): array
    {
        $e = [];
        if (mb_strlen($p) < 6) $e[] = L::t('Şifrə minimum {0} simvol olmalıdır.', 6);
        if (!preg_match('/[^a-zA-Z0-9]/', $p)) $e[] = L::t('Şifrədə ən azı bir xüsusi simvol olmalıdır (məs: ! @ # $).');
        if (!preg_match('/[0-9]/', $p)) $e[] = L::t('Şifrədə ən azı bir rəqəm olmalıdır (0–9).');
        if (!preg_match('/[a-z]/', $p)) $e[] = L::t('Şifrədə ən azı bir kiçik hərf olmalıdır (a–z).');
        if (!preg_match('/[A-Z]/', $p)) $e[] = L::t('Şifrədə ən azı bir böyük hərf olmalıdır (A–Z).');
        return $e;
    }

    /** Identity's default UserName characters. */
    public static function validUserName(string $n): bool
    {
        return $n !== '' && preg_match('/^[a-zA-Z0-9\-._@+]+$/', $n) === 1;
    }

    public static function norm(?string $s): string { return mb_strtoupper(trim((string)$s)); }

    public static function findById(?string $id): ?object
    {
        return $id ? DB::table('AspNetUsers')->where('Id', $id)->first() : null;
    }

    public static function findByName(?string $name): ?object
    {
        return $name ? DB::table('AspNetUsers')->where('NormalizedUserName', self::norm($name))->first() : null;
    }

    public static function findByEmail(?string $email): ?object
    {
        return $email ? DB::table('AspNetUsers')->where('NormalizedEmail', self::norm($email))->first() : null;
    }

    public static function roles(string $userId): array
    {
        return DB::table('AspNetUserRoles')->join('AspNetRoles', 'AspNetRoles.Id', '=', 'AspNetUserRoles.RoleId')
            ->where('AspNetUserRoles.UserId', $userId)->pluck('AspNetRoles.Name')->all();
    }

    public static function isInRole(string $userId, string $role): bool
    {
        return in_array($role, self::roles($userId), true);
    }

    public static function roleId(string $role): string
    {
        $id = DB::table('AspNetRoles')->where('NormalizedName', self::norm($role))->value('Id');
        if ($id) return $id;
        $id = (string)Str::uuid();
        DB::table('AspNetRoles')->insert(['Id' => $id, 'Name' => $role, 'NormalizedName' => self::norm($role), 'ConcurrencyStamp' => (string)Str::uuid()]);
        return $id;
    }

    public static function addToRole(string $userId, string $role): void
    {
        DB::table('AspNetUserRoles')->insertOrIgnore(['UserId' => $userId, 'RoleId' => self::roleId($role)]);
        self::newStamp($userId);
    }

    public static function removeFromRole(string $userId, string $role): void
    {
        DB::table('AspNetUserRoles')->where('UserId', $userId)->where('RoleId', self::roleId($role))->delete();
        self::newStamp($userId);
    }

    /** New SecurityStamp: every other session / token of the user is logged out. */
    public static function newStamp(string $userId): string
    {
        $s = strtoupper(str_replace('-', '', (string)Str::uuid()));
        DB::table('AspNetUsers')->where('Id', $userId)->update(['SecurityStamp' => $s, 'ConcurrencyStamp' => (string)Str::uuid()]);
        return $s;
    }

    public static function create(array $data, string $password, bool $emailConfirmed = false): string
    {
        $id = (string)Str::uuid();
        DB::table('AspNetUsers')->insert([
            'Id' => $id,
            'UserName' => $data['UserName'],
            'NormalizedUserName' => self::norm($data['UserName']),
            'Email' => $data['Email'],
            'NormalizedEmail' => self::norm($data['Email']),
            'EmailConfirmed' => $emailConfirmed ? 1 : 0,
            'PasswordHash' => self::hash($password),
            'SecurityStamp' => strtoupper(str_replace('-', '', (string)Str::uuid())),
            'ConcurrencyStamp' => (string)Str::uuid(),
            'PhoneNumber' => $data['PhoneNumber'] ?? null,
            'PhoneNumberConfirmed' => 0,
            'TwoFactorEnabled' => 0,
            'LockoutEnabled' => 1,
            'AccessFailedCount' => 0,
            'FullName' => $data['FullName'] ?? '',
            'ChatOnline' => 0,
        ]);
        return $id;
    }

    public static function setPassword(string $userId, string $password): void
    {
        DB::table('AspNetUsers')->where('Id', $userId)->update(['PasswordHash' => self::hash($password)]);
        self::newStamp($userId);
    }

    public static function isLockedOut(object $u): bool
    {
        return $u->LockoutEnabled && $u->LockoutEnd && strtotime($u->LockoutEnd . ' UTC') > time();
    }

    public static function lockoutMinutesLeft(object $u): int
    {
        return max(1, (int)ceil((strtotime($u->LockoutEnd . ' UTC') - time()) / 60));
    }

    public static function failed(object $u): void
    {
        $n = (int)$u->AccessFailedCount + 1;
        if ($u->LockoutEnabled && $n >= self::MAX_FAILED) {
            DB::table('AspNetUsers')->where('Id', $u->Id)->update(['AccessFailedCount' => 0, 'LockoutEnd' => gmdate('Y-m-d H:i:s', time() + self::LOCKOUT_MINUTES * 60)]);
        } else {
            DB::table('AspNetUsers')->where('Id', $u->Id)->update(['AccessFailedCount' => $n]);
        }
    }

    public static function succeeded(object $u): void
    {
        if ($u->AccessFailedCount || $u->LockoutEnd) DB::table('AspNetUsers')->where('Id', $u->Id)->update(['AccessFailedCount' => 0, 'LockoutEnd' => null]);
    }

    // ---------- Tokens for e-mail links (confirm e-mail, reset password, change e-mail) ----------
    // Signed with APP_KEY, bound to the SecurityStamp (one use: the stamp changes after use), 24 h.

    public static function makeToken(object $u, string $purpose, string $extra = ''): string
    {
        $exp = time() + 86400;
        $payload = "$purpose|{$u->Id}|$extra|$exp";
        $sig = hash_hmac('sha256', $payload . '|' . $u->SecurityStamp, config('app.key'));
        return rtrim(strtr(base64_encode("$exp.$sig"), '+/', '-_'), '=');
    }

    public static function checkToken(object $u, string $purpose, ?string $token, string $extra = ''): bool
    {
        $raw = base64_decode(strtr((string)$token, '-_', '+/'), true);
        if (!$raw || !str_contains($raw, '.')) return false;
        [$exp, $sig] = explode('.', $raw, 2);
        if ((int)$exp < time()) return false;
        $payload = "$purpose|{$u->Id}|$extra|$exp";
        return hash_equals(hash_hmac('sha256', $payload . '|' . $u->SecurityStamp, config('app.key')), $sig);
    }
}
