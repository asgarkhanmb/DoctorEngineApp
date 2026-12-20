<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Warranty card codes, owner lookup and the card DTO (port of WarrantyCards). */
final class WarrantyCards
{
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    public const CODE_LENGTH = 10;

    public static function newCode(): string
    {
        $s = '';
        for ($i = 0; $i < self::CODE_LENGTH; $i++) $s .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        return $s;
    }

    public static function normalize(?string $code): ?string
    {
        $c = str_replace(['-', ' '], '', strtoupper(trim((string)$code)));
        return strlen($c) === self::CODE_LENGTH && strspn($c, self::ALPHABET) === self::CODE_LENGTH ? $c : null;
    }

    public static function ensureCode(object $w): void
    {
        if (!empty($w->Code)) return;
        for ($i = 0; $i < 5; $i++) {
            $code = self::newCode();
            if (DB::table('Warranties')->where('Code', $code)->exists()) continue;
            DB::table('Warranties')->where('Id', $w->Id)->whereNull('Code')->update(['Code' => $code]);
            $w->Code = DB::table('Warranties')->where('Id', $w->Id)->value('Code');
            return;
        }
    }

    private static function digits(?string $s): string { return preg_replace('/\D+/', '', (string)$s); }

    public static function resolveOwner(?string $userNameOrEmail, ?string $phone): ?string
    {
        $u = ltrim(trim((string)$userNameOrEmail), '@');
        if ($u !== '') {
            $n = mb_strtoupper($u);
            $name = DB::table('AspNetUsers')->where('NormalizedUserName', $n)->orWhere('NormalizedEmail', $n)->value('UserName');
            if ($name !== null) return $name;
        }
        $p = self::digits($phone);
        if (strlen($p) >= 7) {
            $tail = strlen($p) >= 9 ? substr($p, -9) : $p;
            $rows = DB::table('Reservations')->whereNotNull('UserName')->whereNotNull('Phone')->orderByDesc('Id')->limit(5000)->get(['Phone', 'UserName']);
            foreach ($rows as $r) if (str_ends_with(self::digits($r->Phone), $tail)) return $r->UserName;
        }
        return null;
    }

    public static function expiresAt(object $w, object $i): \DateTime
    {
        return WarrantyDate::addMonths(substr($w->CreatedDate, 0, 10), (int)$i->WarrantyMonth);
    }

    public static function qrText(string $siteUrl, string $code): string { return rtrim($siteUrl, '/') . '/warranty/?c=' . $code; }

    /** @param object[] $items */
    public static function toCard(object $w, array $items, ?string $me, string $siteUrl): array
    {
        $today = new \DateTime(substr(now_az(), 0, 10));
        usort($items, fn ($a, $b) => $a->Id <=> $b->Id);
        $last = new \DateTime(substr($w->CreatedDate, 0, 10));
        $list = [];
        foreach ($items as $i) {
            $exp = self::expiresAt($w, $i);
            $days = (int)$today->diff($exp)->format('%r%a');
            if ($exp > $last) $last = $exp;
            $list[] = ['partName' => $i->PartName, 'months' => (int)$i->WarrantyMonth, 'expiresAt' => $exp->format('Y-m-d'), 'daysLeft' => max(0, $days), 'expired' => $days <= 0];
        }
        $left = (int)$today->diff($last)->format('%r%a');
        return ['id' => (int)$w->Id, 'code' => $w->Code ?? '', 'customerFullName' => $w->CustomerFullName ?? '', 'vehicleModel' => $w->VehicleModel ?? '',
            'vehicleYear' => (int)$w->VehicleYear, 'vin' => $w->Vin, 'terms' => $w->Terms ?? '', 'issuedAt' => substr($w->CreatedDate, 0, 10),
            'expiresAt' => $last->format('Y-m-d'), 'daysLeft' => max(0, $left), 'state' => $left <= 0 ? 'expired' : ($left <= 30 ? 'soon' : 'active'),
            'items' => $list, 'qrText' => self::qrText($siteUrl, $w->Code ?? ''), 'mine' => $me !== null && strcasecmp((string)$w->UserName, $me) === 0];
    }
}

/** .NET DateTime.AddMonths (day clamped to the month's last day). */
final class WarrantyDate
{
    public static function addMonths(string $ymd, int $m): \DateTime
    {
        $d = new \DateTime($ymd);
        $day = (int)$d->format('j');
        $d->modify('first day of this month')->modify(($m >= 0 ? '+' : '') . $m . ' month');
        $d->setDate((int)$d->format('Y'), (int)$d->format('n'), min($day, (int)$d->format('t')));
        return $d;
    }
}
