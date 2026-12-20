<?php
namespace App\Services;

/** Garage: next oil change / service dates and the "due soon" state (port of GarageLogic). */
final class GarageLogic
{
    public const SOON_DAYS = 14;
    public const SOON_KM = 1000;
    public const KINDS = ['oil', 'service', 'repair', 'tires', 'other'];

    private static function addMonths(string $date, int $m): string
    {
        $d = new \DateTime(substr($date, 0, 10));
        $day = (int)$d->format('j');
        $d->modify('first day of this month')->modify("+$m month");
        $d->setDate((int)$d->format('Y'), (int)$d->format('n'), min($day, (int)$d->format('t')));
        return $d->format('Y-m-d') . ' 00:00:00';
    }

    /** Recomputes NextOilDate/NextOilKm/NextServiceDate/Mileage from the records; returns the changed columns. */
    public static function recalculate(object $v, array $records): array
    {
        $upd = [];
        $pick = function (string $kind) use ($records) {
            $l = array_values(array_filter($records, fn ($r) => $r->Kind === $kind));
            usort($l, fn ($a, $b) => [$b->Date, $b->Id] <=> [$a->Date, $a->Id]);
            return $l[0] ?? null;
        };
        if ($oil = $pick('oil')) {
            $upd['NextOilDate'] = self::addMonths($oil->Date, max(1, (int)$v->OilIntervalMonths));
            $upd['NextOilKm'] = $oil->Mileage !== null ? (int)$oil->Mileage + max(500, (int)$v->OilIntervalKm) : null;
        }
        if ($svc = $pick('service')) $upd['NextServiceDate'] = self::addMonths($svc->Date, max(1, (int)$v->ServiceIntervalMonths));
        $max = 0;
        foreach ($records as $r) if ($r->Mileage !== null) $max = max($max, (int)$r->Mileage);
        if ($max > (int)$v->Mileage) { $upd['Mileage'] = $max; $upd['MileageUpdatedAt'] = now_az(); }
        return $upd;
    }

    /** @return array{0:string,1:?string} [ok|soon|due, oil|service|null] */
    public static function due(object $v): array
    {
        $today = new \DateTime(substr(now_az(), 0, 10));
        $best = ['ok', null];
        $rank = fn ($s) => ['due' => 2, 'soon' => 1][$s] ?? 0;
        $consider = function (string $state, string $kind) use (&$best, $rank) { if ($rank($state) > $rank($best[0])) $best = [$state, $kind]; };
        $days = fn (string $d) => (int)$today->diff(new \DateTime(substr($d, 0, 10)))->format('%r%a');
        if ($v->NextOilDate) { $x = $days($v->NextOilDate); $consider($x <= 0 ? 'due' : ($x <= self::SOON_DAYS ? 'soon' : 'ok'), 'oil'); }
        if ($v->NextOilKm !== null && $v->Mileage > 0) { $l = $v->NextOilKm - $v->Mileage; $consider($l <= 0 ? 'due' : ($l <= self::SOON_KM ? 'soon' : 'ok'), 'oil'); }
        if ($v->NextServiceDate) { $x = $days($v->NextServiceDate); $consider($x <= 0 ? 'due' : ($x <= self::SOON_DAYS ? 'soon' : 'ok'), 'service'); }
        return $best;
    }

    public static function name(object $v): string { return trim($v->Make . ' ' . $v->Model); }
    public static function day(?string $d): ?string { return $d ? substr($d, 0, 10) : null; }

    public static function parseDay(?string $s): ?string
    {
        if (!is_string($s) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) return null;
        $d = \DateTime::createFromFormat('!Y-m-d', $s);
        return $d && $d->format('Y-m-d') === $s ? $s . ' 00:00:00' : null;
    }

    public static function vehicleDto(object $v, ?string $lastService, int $recordCount): array
    {
        [$state, $kind] = self::due($v);
        return ['id' => (int)$v->Id, 'make' => $v->Make, 'model' => $v->Model, 'year' => (int)$v->Year, 'vin' => $v->Vin, 'plate' => $v->Plate,
            'mileage' => (int)$v->Mileage, 'oilIntervalKm' => (int)$v->OilIntervalKm, 'oilIntervalMonths' => (int)$v->OilIntervalMonths,
            'serviceIntervalMonths' => (int)$v->ServiceIntervalMonths, 'nextOilDate' => self::day($v->NextOilDate),
            'nextOilKm' => $v->NextOilKm === null ? null : (int)$v->NextOilKm, 'nextServiceDate' => self::day($v->NextServiceDate),
            'lastServiceDate' => self::day($lastService), 'recordCount' => $recordCount, 'dueState' => $state, 'dueKind' => $kind];
    }

    public static function recordDto(object $r, ?string $trackingCode): array
    {
        return ['id' => (int)$r->Id, 'kind' => $r->Kind, 'title' => $r->Title, 'notes' => $r->Notes, 'date' => substr($r->Date, 0, 10),
            'mileage' => $r->Mileage === null ? null : (int)$r->Mileage, 'cost' => $r->Cost === null ? null : (float)$r->Cost,
            'reservationId' => $r->ReservationId === null ? null : (int)$r->ReservationId, 'trackingCode' => $trackingCode];
    }

    public static function cleanVin(?string $vin): ?string
    {
        $v = str_replace(' ', '', strtoupper(trim((string)$vin)));
        return $v === '' ? null : $v;
    }

    public static function isValidVin(string $vin): bool { return (bool)preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin); }
}
