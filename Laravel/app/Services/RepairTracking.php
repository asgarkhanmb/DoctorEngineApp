<?php
namespace App\Services;

use App\Hubs\ReservationHub;
use App\Support\L;
use App\Support\Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Live repair tracking: stages with photos, DTOs for the site / apps (port of Web/RepairTracking). */
final class RepairTracking
{
    public const MAX_PHOTO_BYTES = 15 * 1024 * 1024;
    public const MAX_PHOTOS = 8;
    public const STAGES = ['Received', 'Diagnostics', 'InRepair', 'Ready'];

    private static function iso(string $d): string { return str_replace(' ', 'T', substr($d, 0, 19)); }

    /** @param object[] $reservations rows of Reservations with ServiceName */
    public static function build(array $reservations, ?string $me): array
    {
        $ids = array_map(fn ($r) => (int)$r->Id, $reservations);
        $stages = self::stages($ids);
        $reviews = $ids ? DB::table('Reviews')->whereIn('ReservationId', $ids)->pluck('Rating', 'ReservationId')->all() : [];
        $vids = array_values(array_unique(array_filter(array_map(fn ($r) => $r->VehicleId, $reservations))));
        $vehicles = [];
        if ($vids) foreach (DB::table('Vehicles')->whereIn('Id', $vids)->get() as $v) $vehicles[$v->Id] = GarageLogic::name($v);
        $out = [];
        foreach ($reservations as $r) {
            $rating = (int)($reviews[$r->Id] ?? 0);
            $mine = $me !== null && strcasecmp((string)$r->UserName, $me) === 0;
            $out[] = ['id' => (int)$r->Id, 'code' => $r->TrackingCode ?? '', 'service' => L::t($r->ServiceName), 'date' => fmt($r->DateTime, 'd.m.Y'),
                'time' => fmt($r->DateTime, 'H:i'), 'start' => self::iso($r->DateTime), 'status' => $r->Status,
                'reason' => $r->Status === 'Rejected' ? L::t($r->RejectionReason) : null, 'stage' => $r->Stage, 'stages' => $stages[$r->Id] ?? [],
                'vehicleId' => $r->VehicleId === null ? null : (int)$r->VehicleId, 'vehicleName' => $r->VehicleId !== null ? ($vehicles[$r->VehicleId] ?? null) : null,
                'canReview' => $mine && $r->Stage === 'Ready' && $rating === 0, 'reviewRating' => $rating === 0 ? null : $rating];
        }
        return $out;
    }

    public static function stages(array $reservationIds): array
    {
        if (!$reservationIds) return [];
        $rows = DB::table('ReservationStages')->whereIn('ReservationId', $reservationIds)->orderBy('Id')->get();
        $photos = $rows->isEmpty() ? collect() : DB::table('ReservationStagePhotos')->whereIn('StageId', $rows->pluck('Id'))->orderBy('Id')->get()->groupBy('StageId');
        $out = [];
        foreach ($rows as $s)
            $out[$s->ReservationId][] = ['id' => (int)$s->Id, 'stage' => $s->Stage, 'note' => $s->Note, 'createdAt' => self::iso($s->CreatedDate),
                'photos' => isset($photos[$s->Id]) ? $photos[$s->Id]->map(fn ($p) => '/uploads/repairs/' . $p->Path)->values()->all() : []];
        return $out;
    }

    public static function query()
    {
        return DB::table('Reservations as r')->leftJoin('Services as s', 's.Id', '=', 'r.ServiceId')->select('r.*', 's.Name as ServiceName');
    }

    public static function adminDetail(int $id): ?array
    {
        $r = self::query()->where('r.Id', $id)->first();
        if (!$r) return null;
        $vehicle = null;
        if ($r->VehicleId !== null && ($v = DB::table('Vehicles')->where('Id', $r->VehicleId)->first()))
            $vehicle = GarageLogic::name($v) . ' · ' . $v->Year . ($v->Plate !== null ? ' · ' . $v->Plate : '') . ($v->Vin !== null ? ' · VIN ' . $v->Vin : '');
        return ['reservation' => ['id' => (int)$r->Id, 'fullName' => $r->FullName ?? '', 'phone' => $r->Phone ?? '', 'whatsApp' => $r->WhatsApp,
                'serviceName' => $r->ServiceName ?? '', 'dateTime' => self::iso($r->DateTime), 'note' => $r->Note, 'status' => $r->Status ?? '',
                'rejectionReason' => $r->RejectionReason, 'stage' => $r->Stage],
            'trackingCode' => $r->TrackingCode, 'userName' => $r->UserName, 'vehicleName' => $vehicle, 'stage' => $r->Stage,
            'stages' => self::stages([$id])[$id] ?? []];
    }

    /** @param UploadedFile[] $photos  @return ?string error */
    public static function addStage(int $reservationId, ?string $stage, ?string $note, array $photos, string $by): ?string
    {
        if (!in_array($stage, self::STAGES, true)) return L::t('Mərhələ düzgün deyil.');
        $note = trim((string)$note) === '' ? null : mb_substr(trim($note), 0, 1000);
        if (count($photos) > self::MAX_PHOTOS) return L::t('Ən çox {0} şəkil əlavə etmək olar.', self::MAX_PHOTOS);
        foreach ($photos as $f) {
            $ext = Upload::ext($f);
            if (!$f->isValid() || $f->getSize() === 0 || $f->getSize() > self::MAX_PHOTO_BYTES || !in_array($ext, Upload::IMAGE_EXT, true) || !Upload::signatureMatches($f->getRealPath(), $ext))
                return L::t('Yalnız şəkil (jpg, png, webp, maks. 15 MB) yükləmək olar.');
        }
        $r = self::query()->where('r.Id', $reservationId)->first();
        if (!$r) return L::t('Rezervasiya tapılmadı.');
        if ($r->Status === 'Rejected') return L::t('Rədd edilmiş rezervasiyanın mərhələsi dəyişdirilə bilməz.');
        $saved = array_map(fn ($f) => Upload::save($f, 'repairs'), $photos);
        $changed = $r->Stage !== $stage;
        $status = $r->Status === 'Pending' ? 'Confirmed' : $r->Status;
        DB::transaction(function () use ($r, $stage, $note, $by, $saved, $status) {
            DB::table('Reservations')->where('Id', $r->Id)->update(['Status' => $status, 'Stage' => $stage, 'StageUpdatedAt' => now_az()]);
            $sid = DB::table('ReservationStages')->insertGetId(['ReservationId' => $r->Id, 'Stage' => $stage, 'Note' => $note, 'ByUserName' => $by, 'CreatedDate' => now_az()]);
            foreach ($saved as $p) DB::table('ReservationStagePhotos')->insert(['StageId' => $sid, 'Path' => $p]);
        });
        try {
            if ($r->TrackingCode) ReservationHub::send('g:' . ReservationHub::trackGroup($r->TrackingCode), 'StageChanged', [['code' => $r->TrackingCode, 'id' => (int)$r->Id, 'stage' => $stage, 'status' => $status]]);
            ReservationHub::send('g:' . ReservationHub::ADMINS, 'ReservationUpdated', [['id' => (int)$r->Id, 'status' => $status, 'stage' => $stage, 'reason' => $r->RejectionReason]]);
        } catch (\Throwable $e) { report($e); }
        if ($r->UserName !== null)
            AppNotifier::notify($r->UserName, 'repair_stage', refId: (int)$r->Id, refCode: $stage, snippet: $note ?? ($saved ? '📷 ' . count($saved) : null));
        if ($stage === 'Ready' && $changed) self::onReady($r);
        return null;
    }

    private static function onReady(object $r): void
    {
        if ($r->VehicleId !== null && !DB::table('VehicleServiceRecords')->where('ReservationId', $r->Id)->exists()
            && ($v = DB::table('Vehicles')->where('Id', $r->VehicleId)->first())) {
            $notes = DB::table('ReservationStages')->where('ReservationId', $r->Id)->whereNotNull('Note')->orderBy('Id')->pluck('Note')->all();
            $name = $r->ServiceName ?? 'DoctorEngine';
            $text = implode("\n", $notes);
            DB::table('VehicleServiceRecords')->insert(['VehicleId' => $v->Id, 'Kind' => mb_stripos($name, 'yağ') !== false ? 'oil' : 'repair',
                'Title' => mb_substr($name, 0, 120), 'Notes' => $text === '' ? null : mb_substr($text, 0, 1000), 'Date' => substr(now_az(), 0, 10) . ' 00:00:00',
                'Mileage' => $v->Mileage > 0 ? $v->Mileage : null, 'ReservationId' => $r->Id, 'CreatedDate' => now_az()]);
            $upd = GarageLogic::recalculate($v, DB::table('VehicleServiceRecords')->where('VehicleId', $v->Id)->get()->all());
            if ($upd) DB::table('Vehicles')->where('Id', $v->Id)->update($upd);
        }
        if ($r->UserName !== null && !DB::table('Reviews')->where('ReservationId', $r->Id)->exists())
            AppNotifier::notify($r->UserName, 'review_request', refId: (int)$r->Id, refCode: $r->TrackingCode, snippet: L::t($r->ServiceName));
    }
}
