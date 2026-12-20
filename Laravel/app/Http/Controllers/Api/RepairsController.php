<?php
namespace App\Http\Controllers\Api;

use App\Hubs\ReservationHub;
use App\Services\RepairTracking as RT;
use App\Support\Me;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RepairsController extends ApiBase
{
    private function notFound() { return $this->fail(404, $this->t('Rezervasiya tapılmadı.')); }

    public function mine()
    {
        $rows = RT::query()->where('r.UserName', $this->me())->orderByDesc('r.DateTime')->limit(50)->get()->all();
        return $this->json(RT::build($rows, $this->me()));
    }

    public function mineOne($id)
    {
        $r = RT::query()->where('r.Id', (int)$id)->where('r.UserName', $this->me())->first();
        return $r ? $this->json(RT::build([$r], $this->me())[0]) : $this->notFound();
    }

    public function track($code)
    {
        if (!ReservationHub::isValidCode($code)) return $this->notFound();
        $r = RT::query()->where('r.TrackingCode', strtolower($code))->first();
        return $r ? $this->json(RT::build([$r], $this->me())[0]) : $this->notFound();
    }

    public function claim(Request $r)
    {
        $codes = $r->json()->all();
        $list = array_slice(array_values(array_unique(array_map('strtolower', array_filter(is_array($codes) ? $codes : [], fn ($c) => ReservationHub::isValidCode($c))))), 0, 50);
        if ($list) DB::table('Reservations')->whereIn('TrackingCode', $list)->whereNull('UserName')->update(['UserName' => $this->me()]);
        return $this->noContent();
    }

    public function detail($id)
    {
        $d = RT::adminDetail((int)$id);
        return $d ? $this->json($d) : $this->notFound();
    }

    public function addStage(Request $r, $id)
    {
        $photos = $r->file('photos') ?? [];
        if (!is_array($photos)) $photos = [$photos];
        $err = RT::addStage((int)$id, $r->input('stage'), $r->input('note'), $photos, Me::name());
        if ($err) return $this->fail(400, $err);
        return $this->json(RT::adminDetail((int)$id));
    }

    public function scan(Request $r)
    {
        $c = trim((string)$r->query('code'));
        if (ReservationHub::isValidCode($c)) {
            $c = strtolower($c);
            if ($x = RT::query()->where('r.TrackingCode', $c)->first())
                return $this->json(['kind' => 'reservation', 'id' => (int)$x->Id, 'code' => $c, 'title' => $x->FullName ?? '', 'subtitle' => $x->ServiceName . ' · ' . fmt($x->DateTime, 'd.m.Y H:i')]);
        }
        $w = DB::table('Warranties')->where('Code', strtoupper($c))->where('SoftDeleted', 0)->first();
        if ($w) return $this->json(['kind' => 'warranty', 'id' => (int)$w->Id, 'code' => $w->Code, 'title' => $w->CustomerFullName ?? '', 'subtitle' => $w->VehicleModel . ' · ' . $w->VehicleYear]);
        return $this->fail(404, $this->t('Kod tapılmadı.'));
    }
}
