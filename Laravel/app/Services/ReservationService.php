<?php
namespace App\Services;

use App\Hubs\ReservationHub;
use App\Support\L;
use App\Support\Me;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Bookings: rules, free slots, status for the customer, admin actions + live events (port of ReservationService). */
class ReservationService
{
    public const OPENING_HOUR = 10;
    public const CLOSING_HOUR = 20;
    public const MAX_DAYS_AHEAD = 10;
    public const SLOT_MINUTES = 30;

    /** @return array{success:bool,message:string,trackingCode:?string} */
    public static function tryCreate(array $m): array
    {
        $fail = fn ($msg) => ['success' => false, 'message' => $msg, 'trackingCode' => null];
        try { $dt = new \DateTime((string)$m['DateTime']); } catch (\Throwable) { return $fail(L::t('Məlumatları düzgün doldurun!')); }
        $dt->setTime((int)$dt->format('H'), (int)$dt->format('i'), 0);
        $now = new \DateTime(now_az());

        if ($dt < $now) return $fail(L::t('Keçmiş tarix üçün rezervasiya edilə bilməz.'));
        $h = (int)$dt->format('H');
        if ($h < self::OPENING_HOUR || $h >= self::CLOSING_HOUR)
            return $fail(L::t('Rezervasiya yalnız {0}:00 – {1}:00 arası mümkündür.', self::OPENING_HOUR, self::CLOSING_HOUR));
        if ($dt > (clone $now)->modify('+' . self::MAX_DAYS_AHEAD . ' days'))
            return $fail(L::t('Rezervasiya maksimum {0} gün öncədən edilə bilər.', self::MAX_DAYS_AHEAD));

        $service = DB::table('Services')->where('Id', (int)$m['ServiceId'])->first();
        if (!$service) return $fail(L::t('Seçilən xidmət tapılmadı.'));

        $phone = trim((string)$m['Phone']);
        $dayStart = (clone $dt)->setTime(0, 0)->format('Y-m-d H:i:s');
        $dayEnd = (clone $dt)->setTime(0, 0)->modify('+1 day')->format('Y-m-d H:i:s');
        $at = $dt->format('Y-m-d H:i:s');

        return DB::transaction(function () use ($m, $dt, $at, $phone, $dayStart, $dayEnd, $service, $fail) {
            // 1) same phone — same day
            if (DB::table('Reservations')->where('Phone', $phone)->where('DateTime', '>=', $dayStart)->where('DateTime', '<', $dayEnd)->where('Status', '!=', 'Rejected')->exists())
                return $fail(L::t('Bu telefon nömrəsi ilə bu gün üçün artıq rezervasiya edilib.'));
            // 2) same minute — same service
            $slotEnd = (clone $dt)->modify('+1 minute')->format('Y-m-d H:i:s');
            if (DB::table('Reservations')->where('ServiceId', $service->Id)->where('DateTime', '>=', $at)->where('DateTime', '<', $slotEnd)->where('Status', '!=', 'Rejected')->exists())
                return $fail(L::t('Seçilən tarix və saat artıq rezerv olunub. Başqa saat seçin.'));

            $code = Str::uuid()->getHex()->toString();
            $row = [
                'FullName' => trim((string)$m['FullName']), 'Phone' => $phone, 'WhatsApp' => trim((string)$m['WhatsApp']),
                'ServiceId' => $service->Id, 'DateTime' => $at, 'Status' => 'Pending', 'Note' => trim((string)($m['Note'] ?? '')),
                'RejectionReason' => '', 'TrackingCode' => $code, 'SoftDeleted' => 0, 'CreatedDate' => now_az(),
            ];
            // signed in — "My repairs", notifications, review; the car only when it is theirs
            if ($me = Me::name()) {
                $row['UserName'] = $me;
                $vid = $m['VehicleId'] ?? null;
                if (is_numeric($vid) && DB::table('Vehicles')->where('Id', (int)$vid)->where('UserName', $me)->exists()) $row['VehicleId'] = (int)$vid;
            }
            $id = DB::table('Reservations')->insertGetId($row);
            $row['Id'] = $id;

            ReservationHub::send('all', 'SlotTaken', [self::slotPayload((object)$row)]);
            ReservationHub::send('g:' . ReservationHub::ADMINS, 'ReservationCreated', [self::adminPayload((object)$row, $service->Name)]);
            return ['success' => true, 'message' => L::t('Rezervasiyanız qəbul edildi! Statusu bu səhifədə canlı izləyə bilərsiniz.'), 'trackingCode' => $code];
        });
    }

    /** @return array<int,array{t:string,s:string}> */
    public static function slots(int $serviceId, string $date): array
    {
        $day = new \DateTime(substr($date, 0, 10));
        $now = new \DateTime(now_az());
        $limit = (clone $now)->modify('+' . self::MAX_DAYS_AHEAD . ' days');
        $busy = DB::table('Reservations')->where('ServiceId', $serviceId)
            ->where('DateTime', '>=', $day->format('Y-m-d 00:00:00'))->where('DateTime', '<', (clone $day)->modify('+1 day')->format('Y-m-d 00:00:00'))
            ->where('Status', '!=', 'Rejected')->pluck('DateTime')->map(fn ($d) => substr($d, 11, 5))->flip()->all();
        $out = [];
        $t = (clone $day)->setTime(self::OPENING_HOUR, 0);
        $end = (clone $day)->setTime(self::CLOSING_HOUR, 0);
        for (; $t < $end; $t->modify('+' . self::SLOT_MINUTES . ' minutes')) {
            $key = $t->format('H:i');
            $state = ($t <= $now || $t > $limit) ? 'past' : (isset($busy[$key]) ? 'busy' : 'free');
            $out[] = ['t' => $key, 's' => $state];
        }
        return $out;
    }

    public static function lookup(array $codes): array
    {
        $list = array_slice(array_values(array_unique(array_map('strtolower', array_filter($codes, [ReservationHub::class, 'isValidCode'])))), 0, 10);
        if (!$list) return [];
        return DB::table('Reservations')->leftJoin('Services', 'Services.Id', '=', 'Reservations.ServiceId')
            ->whereIn('Reservations.TrackingCode', $list)->orderByDesc('Reservations.DateTime')
            ->get(['Reservations.*', 'Services.Name as ServiceName'])->map(fn ($r) => self::toStatus($r))->all();
    }

    public static function toStatus(object $r): array
    {
        return [
            'code' => $r->TrackingCode,
            'service' => L::t($r->ServiceName ?? null),
            'date' => fmt($r->DateTime, 'd.m.Y'),
            'time' => fmt($r->DateTime, 'H:i'),
            'status' => $r->Status,
            'reason' => $r->Status === 'Rejected' ? L::t($r->RejectionReason) : null,
        ];
    }

    public static function delete(int $id): void
    {
        $r = DB::table('Reservations')->where('Id', $id)->first();
        if (!$r) return;
        DB::table('Reservations')->where('Id', $id)->delete();
        if ($r->Status !== 'Rejected') ReservationHub::send('all', 'SlotFreed', [self::slotPayload($r)]);
        ReservationHub::send('g:' . ReservationHub::ADMINS, 'ReservationDeleted', [['id' => $id, 'status' => $r->Status]]);
        if ($r->TrackingCode) ReservationHub::send('g:' . ReservationHub::trackGroup($r->TrackingCode), 'StatusChanged', [['code' => $r->TrackingCode, 'status' => 'Deleted', 'reason' => null]]);
    }

    public static function confirm(int $id): ?object
    {
        $r = DB::table('Reservations')->where('Id', $id)->first();
        if (!$r) return null;
        DB::table('Reservations')->where('Id', $id)->update(['Status' => 'Confirmed']);
        $r->Status = 'Confirmed';
        self::notifyStatus($r);
        return $r;
    }

    public static function reject(int $id, string $reason): ?object
    {
        $r = DB::table('Reservations')->where('Id', $id)->first();
        if (!$r) return null;
        DB::table('Reservations')->where('Id', $id)->update(['Status' => 'Rejected', 'RejectionReason' => $reason]);
        $r->Status = 'Rejected';
        $r->RejectionReason = $reason;
        ReservationHub::send('all', 'SlotFreed', [self::slotPayload($r)]);   // the slot is free again
        self::notifyStatus($r);
        return $r;
    }

    private static function notifyStatus(object $r): void
    {
        ReservationHub::send('g:' . ReservationHub::ADMINS, 'ReservationUpdated', [['id' => $r->Id, 'status' => $r->Status, 'reason' => $r->RejectionReason]]);
        if ($r->TrackingCode) ReservationHub::send('g:' . ReservationHub::trackGroup($r->TrackingCode), 'StatusChanged',
            [['code' => $r->TrackingCode, 'status' => $r->Status, 'reason' => $r->Status === 'Rejected' ? $r->RejectionReason : null]]);
    }

    public static function slotPayload(object $r): array
    {
        return ['serviceId' => (int)$r->ServiceId, 'date' => fmt($r->DateTime, 'Y-m-d'), 'time' => fmt($r->DateTime, 'H:i')];
    }

    public static function adminPayload(object $r, ?string $serviceName): array
    {
        return ['id' => (int)$r->Id, 'fullName' => $r->FullName, 'phone' => $r->Phone, 'whatsApp' => $r->WhatsApp, 'serviceName' => $serviceName,
            'date' => fmt($r->DateTime, 'd.m.Y'), 'time' => fmt($r->DateTime, 'H:i'), 'note' => $r->Note, 'status' => $r->Status];
    }
}
