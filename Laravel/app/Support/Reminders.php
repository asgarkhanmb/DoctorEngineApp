<?php
namespace App\Support;

use App\Services\AppNotifier;
use App\Services\GarageLogic;
use Illuminate\Support\Facades\DB;

/**
 * Reminders (ReminderWorker), at most every 30 min, only 10:00–20:00 Baku time:
 * reservation tomorrow, vehicle oil/service due, warranty expiring in 30 / 7 days. Each one once (ReminderLogs).
 */
final class Reminders
{
    public static function run(): void
    {
        $now = new \DateTime(now_az());
        $h = (int)$now->format('G');
        if ($h < 10 || $h >= 20) return;
        if (!\Illuminate\Support\Facades\Cache::add('de.reminders', 1, 1800)) return;
        $once = function (string $key) use ($now): bool {
            return DB::table('ReminderLogs')->insertOrIgnore(['Key' => $key, 'SentAt' => $now->format('Y-m-d H:i:s')]) > 0;
        };

        // 1. tomorrow's reservations
        $t = (clone $now)->setTime(0, 0)->modify('+1 day');
        $rows = DB::table('Reservations')->leftJoin('Services', 'Services.Id', '=', 'Reservations.ServiceId')
            ->whereNotNull('Reservations.UserName')->where('Reservations.Status', '!=', 'Rejected')
            ->where('Reservations.DateTime', '>=', $t->format('Y-m-d H:i:s'))->where('Reservations.DateTime', '<', (clone $t)->modify('+1 day')->format('Y-m-d H:i:s'))
            ->get(['Reservations.*', 'Services.Name as ServiceName']);
        foreach ($rows as $r) {
            if (!$once('res:' . $r->Id)) continue;
            AppNotifier::notify($r->UserName, 'reservation_reminder', snippet: $r->ServiceName . ' · ' . fmt($r->DateTime, 'd.m.Y H:i'), refId: (int)$r->Id, refCode: $r->TrackingCode);
        }

        // 2. vehicles
        foreach (DB::table('Vehicles')->where(fn ($q) => $q->whereNotNull('NextOilDate')->orWhereNotNull('NextOilKm')->orWhereNotNull('NextServiceDate'))->get() as $v) {
            [$state, $kind] = GarageLogic::due($v);
            if ($state === 'ok' || $kind === null) continue;
            if ($kind === 'oil') {
                $target = ($v->NextOilDate ? fmt($v->NextOilDate, 'd.m.Y') : '') . ($v->NextOilKm !== null ? ($v->NextOilDate ? ' / ' : '') . number_format((int)$v->NextOilKm, 0, '.', ' ') . ' km' : '');
                $key = "veh:{$v->Id}:oil:" . ($v->NextOilDate ? fmt($v->NextOilDate, 'Ymd') : '') . '-' . $v->NextOilKm . ":$state";
            } else {
                $target = $v->NextServiceDate ? fmt($v->NextServiceDate, 'd.m.Y') : '';
                $key = "veh:{$v->Id}:service:" . ($v->NextServiceDate ? fmt($v->NextServiceDate, 'Ymd') : '') . ":$state";
            }
            if (!$once($key)) continue;
            AppNotifier::notify($v->UserName, 'vehicle_due', snippet: GarageLogic::name($v) . ' · ' . $target, refId: (int)$v->Id, refCode: $kind);
        }

        // 3. warranties
        $today = (clone $now)->setTime(0, 0);
        $items = DB::table('WarrantyItems as i')->join('Warranties as w', 'w.Id', '=', 'i.WarrantyId')
            ->whereNotNull('w.UserName')->where('w.SoftDeleted', 0)->get(['i.Id', 'i.PartName', 'i.WarrantyMonth', 'w.Id as WId', 'w.Code', 'w.UserName', 'w.CreatedDate']);
        foreach ($items as $it) {
            $exp = (new \DateTime(substr($it->CreatedDate, 0, 10)))->modify('+' . (int)$it->WarrantyMonth . ' month');
            $days = (int)$today->diff($exp)->format('%r%a');
            if ($days <= 0 || $days > 30) continue;
            $mark = $days <= 7 ? 7 : 30;
            if (!$once("war:{$it->Id}:$mark")) continue;
            AppNotifier::notify($it->UserName, 'warranty_expiring', snippet: $it->PartName . ' · ' . $exp->format('d.m.Y'), refId: (int)$it->WId, refCode: $it->Code);
        }
    }
}
