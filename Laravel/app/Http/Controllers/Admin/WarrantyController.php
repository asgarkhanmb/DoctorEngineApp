<?php
namespace App\Http\Controllers\Admin;

use App\Services\WarrantyCards;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarrantyController extends AdminBase
{
    /** Warranty with its items (Include(w => w.Items)). */
    public static function load(int $id): ?object
    {
        $w = DB::table('Warranties')->where('Id', $id)->first();
        if ($w) $w->Items = DB::table('WarrantyItems')->where('WarrantyId', $w->Id)->orderBy('Id')->get()->all();
        return $w;
    }

    public function index()
    {
        $ws = DB::table('Warranties')->orderByDesc('CreatedDate')->get()->all();
        $items = DB::table('WarrantyItems')->orderBy('Id')->get()->groupBy('WarrantyId');
        foreach ($ws as $w) $w->Items = isset($items[$w->Id]) ? $items[$w->Id]->all() : [];
        return $this->page('warranty.index', $ws);
    }

    public function detail($id)
    {
        $w = self::load($this->int($id));
        if (!$w) abort(404);
        return $this->page('warranty.detail', $w);
    }

    public function create()
    {
        return $this->page('warranty.create', (object)['CustomerFullName' => '', 'VehicleModel' => '', 'VehicleYear' => (int)date('Y'), 'Terms' => '',
            'CustomerUserName' => '', 'CustomerPhone' => '', 'Vin' => '', 'Items' => [(object)['PartName' => '', 'WarrantyMonth' => 6]]]);
    }

    public function createPost(Request $r)
    {
        $err = $this->check([
            'CustomerFullName' => ['required' => 'Müştərinin adını daxil edin', 'max:100' => 'Ad maksimum 100 simvol ola bilər'],
            'VehicleModel' => ['required' => 'Avtomobil modelini daxil edin', 'max:100' => 'Model maksimum 100 simvol ola bilər'],
            'VehicleYear' => ['range:1950,2100' => 'İl düzgün deyil'],
            'Terms' => ['required' => 'Zəmanət şərtlərini daxil edin'],
            'CustomerUserName' => ['max:256' => 'Maksimum 256 simvol'], 'CustomerPhone' => ['max:30' => 'Maksimum 30 simvol'], 'Vin' => ['max:17' => 'VIN maksimum 17 simvol'],
        ], $r);
        $items = array_values(array_filter((array)$r->input('Items', []), 'is_array'));
        if (!$items) $err['Items'] = 'Ən azı bir detal əlavə edin';
        foreach ($items as $i => $it) {
            $pn = trim((string)($it['PartName'] ?? ''));
            if ($pn === '') $err["Items_{$i}_PartName"] = 'Detalın adını daxil edin';
            elseif (mb_strlen($pn) > 100) $err["Items_{$i}_PartName"] = 'Detalın adı maksimum 100 simvol ola bilər';
            $mo = $it['WarrantyMonth'] ?? null;
            if (!is_numeric($mo) || $mo < 1 || $mo > 120) $err["Items_{$i}_WarrantyMonth"] = 'Müddət 1–120 ay olmalıdır';
        }
        if ($err) return $this->invalid($err);

        $blank = fn ($v) => trim((string)$v) === '' ? null : trim((string)$v);
        DB::transaction(function () use ($r, $items, $blank) {
            $id = DB::table('Warranties')->insertGetId([
                'Code' => WarrantyCards::newCode(),
                'UserName' => WarrantyCards::resolveOwner($r->input('CustomerUserName'), $r->input('CustomerPhone')),
                'CustomerPhone' => $blank($r->input('CustomerPhone')),
                'Vin' => ($v = $blank($r->input('Vin'))) ? strtoupper($v) : null,
                'CustomerFullName' => $r->input('CustomerFullName'), 'VehicleModel' => $r->input('VehicleModel'),
                'VehicleYear' => (int)$r->input('VehicleYear'), 'Terms' => $r->input('Terms'),
                'SoftDeleted' => 0, 'CreatedDate' => now_az(),
            ]);
            foreach ($items as $it)
                DB::table('WarrantyItems')->insert(['WarrantyId' => $id, 'PartName' => $it['PartName'], 'WarrantyMonth' => (int)$it['WarrantyMonth'], 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        });
        return $this->toIndex('Warranty');
    }

    public function deletePost($id)
    {
        DB::transaction(function () use ($id) {
            DB::table('WarrantyItems')->where('WarrantyId', $this->int($id))->delete();
            DB::table('Warranties')->where('Id', $this->int($id))->delete();
        });
        return $this->toIndex('Warranty');
    }

    /** PDF (was Rotativa) — opens in the browser's PDF viewer; ?download=1 saves it. */
    public function print($id)
    {
        $w = self::load($this->int($id));
        if (!$w) abort(404);
        return \App\Support\WarrantyPdf::response($w, !request()->boolean('download'));
    }
}
