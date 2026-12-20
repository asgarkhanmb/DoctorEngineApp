<?php
namespace App\Http\Controllers\Api;

use App\Services\GarageLogic as G;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GarageController extends ApiBase
{
    private const MAX_VEHICLES = 20;

    public function list()
    {
        $vs = DB::table('Vehicles')->where('UserName', $this->me())->orderBy('Id')->get();
        $stats = $vs->isEmpty() ? collect() : DB::table('VehicleServiceRecords')->whereIn('VehicleId', $vs->pluck('Id'))
            ->groupBy('VehicleId')->selectRaw('VehicleId, COUNT(*) as Cnt, MAX(Date) as Last')->get()->keyBy('VehicleId');
        return $this->json($vs->map(fn ($v) => G::vehicleDto($v, $stats[$v->Id]->Last ?? null, (int)($stats[$v->Id]->Cnt ?? 0)))->values());
    }

    private function find($id): ?object { return DB::table('Vehicles')->where('Id', (int)$id)->where('UserName', $this->me())->first(); }
    private function notFound() { return $this->fail(404, $this->t('Maşın tapılmadı.')); }

    private function detail(object $v): array
    {
        $v = DB::table('Vehicles')->where('Id', $v->Id)->first();
        $recs = DB::table('VehicleServiceRecords')->where('VehicleId', $v->Id)->orderByDesc('Date')->orderByDesc('Id')->get();
        $resIds = $recs->pluck('ReservationId')->filter()->values();
        $codes = $resIds->isEmpty() ? [] : DB::table('Reservations')->whereIn('Id', $resIds)->pluck('TrackingCode', 'Id')->all();
        return ['vehicle' => G::vehicleDto($v, $recs->first()->Date ?? null, $recs->count()),
            'records' => $recs->map(fn ($r) => G::recordDto($r, $r->ReservationId !== null ? ($codes[$r->ReservationId] ?? null) : null))->values()->all()];
    }

    public function get($id) { $v = $this->find($id); return $v ? $this->json($this->detail($v)) : $this->notFound(); }

    /** Validates a VehicleRequest; returns [error, columns]. */
    private function apply(?object $cur, Request $r): array
    {
        $make = trim((string)$r->input('make')); $model = trim((string)$r->input('model'));
        $year = (int)$r->input('year'); $mileage = (int)$r->input('mileage');
        if ($make === '' || mb_strlen($make) > 60) return [$this->t('Markanı daxil edin.'), null];
        if ($model === '' || mb_strlen($model) > 60) return [$this->t('Modeli daxil edin.'), null];
        if ($year < 1950 || $year > (int)substr(now_az(), 0, 4) + 1) return [$this->t('İl düzgün deyil.'), null];
        if ($mileage < 0 || $mileage > 3000000) return [$this->t('Yürüş düzgün deyil.'), null];
        $vin = G::cleanVin($r->input('vin'));
        if ($vin !== null && !G::isValidVin($vin)) return [$this->t('VIN 17 simvol olmalıdır (I, O, Q hərfləri olmur).'), null];
        $plate = trim((string)$r->input('plate'));
        $c = ['Make' => $make, 'Model' => $model, 'Year' => $year, 'Vin' => $vin, 'Plate' => $plate === '' ? null : mb_substr(mb_strtoupper($plate), 0, 20)];
        if (!$cur || $mileage !== (int)$cur->Mileage) { $c['Mileage'] = $mileage; $c['MileageUpdatedAt'] = now_az(); }
        $clamp = fn ($v, $a, $b) => max($a, min($b, (int)$v));
        if (is_numeric($r->input('oilIntervalKm'))) $c['OilIntervalKm'] = $clamp($r->input('oilIntervalKm'), 1000, 50000);
        if (is_numeric($r->input('oilIntervalMonths'))) $c['OilIntervalMonths'] = $clamp($r->input('oilIntervalMonths'), 1, 36);
        if (is_numeric($r->input('serviceIntervalMonths'))) $c['ServiceIntervalMonths'] = $clamp($r->input('serviceIntervalMonths'), 1, 48);
        if ($d = G::parseDay($r->input('nextOilDate'))) $c['NextOilDate'] = $d;
        if (is_numeric($r->input('nextOilKm')) && (int)$r->input('nextOilKm') > 0) $c['NextOilKm'] = (int)$r->input('nextOilKm');
        if ($d = G::parseDay($r->input('nextServiceDate'))) $c['NextServiceDate'] = $d;
        return [null, $c];
    }

    public function create(Request $r)
    {
        if (DB::table('Vehicles')->where('UserName', $this->me())->count() >= self::MAX_VEHICLES)
            return $this->fail(400, $this->t('Ən çox {0} maşın əlavə etmək olar.', self::MAX_VEHICLES));
        [$err, $c] = $this->apply(null, $r);
        if ($err) return $this->fail(400, $err);
        // EF defaults for a new Vehicle (int 0 / model defaults)
        $c += ['OilIntervalKm' => 10000, 'OilIntervalMonths' => 12, 'ServiceIntervalMonths' => 12];
        $id = DB::table('Vehicles')->insertGetId($c + ['UserName' => $this->me(), 'CreatedDate' => now_az(), 'MileageUpdatedAt' => now_az()]);
        return $this->json($this->detail((object)['Id' => $id]));
    }

    public function update(Request $r, $id)
    {
        $v = $this->find($id);
        if (!$v) return $this->notFound();
        [$err, $c] = $this->apply($v, $r);
        if ($err) return $this->fail(400, $err);
        DB::table('Vehicles')->where('Id', $v->Id)->update($c);
        return $this->json($this->detail($v));
    }

    public function mileage(Request $r, $id)
    {
        $v = $this->find($id);
        if (!$v) return $this->notFound();
        $m = (int)$r->input('mileage');
        if ($m < 0 || $m > 3000000) return $this->fail(400, $this->t('Yürüş düzgün deyil.'));
        DB::table('Vehicles')->where('Id', $v->Id)->update(['Mileage' => $m, 'MileageUpdatedAt' => now_az()]);
        return $this->json($this->detail($v)['vehicle']);
    }

    public function delete($id)
    {
        $v = $this->find($id);
        if (!$v) return $this->notFound();
        DB::transaction(function () use ($v) {
            DB::table('VehicleServiceRecords')->where('VehicleId', $v->Id)->delete();
            DB::table('Reservations')->where('VehicleId', $v->Id)->update(['VehicleId' => null]);
            DB::table('Vehicles')->where('Id', $v->Id)->delete();
        });
        return $this->noContent();
    }

    private function applyRecord(Request $r): array
    {
        $kind = in_array($r->input('kind'), G::KINDS, true) ? $r->input('kind') : 'other';
        $title = trim((string)$r->input('title'));
        if ($title === '' || mb_strlen($title) > 120) return [$this->t('Başlığı daxil edin.'), null];
        $date = G::parseDay($r->input('date'));
        if (!$date) return [$this->t('Tarix düzgün deyil.'), null];
        if (substr($date, 0, 10) > (new \DateTime(substr(now_az(), 0, 10)))->modify('+1 day')->format('Y-m-d')) return [$this->t('Gələcək tarix seçmək olmaz.'), null];
        $mi = $r->input('mileage'); $cost = $r->input('cost');
        if ($mi !== null && ((int)$mi < 0 || (int)$mi > 3000000)) return [$this->t('Yürüş düzgün deyil.'), null];
        if ($cost !== null && ((float)$cost < 0 || (float)$cost > 10000000)) return [$this->t('Məbləğ düzgün deyil.'), null];
        $notes = trim((string)$r->input('notes'));
        return [null, ['Kind' => $kind, 'Title' => $title, 'Notes' => $notes === '' ? null : mb_substr($notes, 0, 1000), 'Date' => $date,
            'Mileage' => $mi === null ? null : (int)$mi, 'Cost' => $cost === null ? null : (float)$cost]];
    }

    private function recalc(object $v): void
    {
        $v = DB::table('Vehicles')->where('Id', $v->Id)->first();
        $upd = G::recalculate($v, DB::table('VehicleServiceRecords')->where('VehicleId', $v->Id)->get()->all());
        if ($upd) DB::table('Vehicles')->where('Id', $v->Id)->update($upd);
    }

    public function addRecord(Request $r, $id)
    {
        $v = $this->find($id);
        if (!$v) return $this->notFound();
        [$err, $c] = $this->applyRecord($r);
        if ($err) return $this->fail(400, $err);
        DB::table('VehicleServiceRecords')->insert($c + ['VehicleId' => $v->Id, 'CreatedDate' => now_az()]);
        $this->recalc($v);
        return $this->json($this->detail($v));
    }

    private function findRecord($rid): array
    {
        $rec = DB::table('VehicleServiceRecords')->where('Id', (int)$rid)->first();
        return $rec ? [$rec, $this->find($rec->VehicleId)] : [null, null];
    }

    public function updateRecord(Request $r, $recordId)
    {
        [$rec, $v] = $this->findRecord($recordId);
        if (!$rec || !$v) return $this->notFound();
        [$err, $c] = $this->applyRecord($r);
        if ($err) return $this->fail(400, $err);
        DB::table('VehicleServiceRecords')->where('Id', $rec->Id)->update($c);
        $this->recalc($v);
        return $this->json($this->detail($v));
    }

    public function deleteRecord($recordId)
    {
        [$rec, $v] = $this->findRecord($recordId);
        if (!$rec || !$v) return $this->notFound();
        DB::table('VehicleServiceRecords')->where('Id', $rec->Id)->delete();
        $this->recalc($v);
        return $this->json($this->detail($v));
    }
}
