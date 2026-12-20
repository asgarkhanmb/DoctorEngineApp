<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MapController extends AdminBase
{
    private const RULES = ['Address' => ['required' => 'Ünvan tələb olunur'],
        'MapUrl' => ['required' => 'Xəritə linki tələb olunur', 'regex:~^https://[^\s"\'<>]+$~' => 'Xəritə linki https:// ilə başlamalıdır']];

    public function index() { return redirect(DB::table('Maps')->exists() ? '/Admin/Map/Edit' : '/Admin/Map/Create'); }

    public function create()
    {
        if (DB::table('Maps')->exists()) return redirect('/Admin/Map/Edit');
        return $this->page('map.create', (object)['Id' => 0, 'Address' => '', 'MapUrl' => '']);
    }

    public function createPost(Request $r)
    {
        if ($err = $this->check(self::RULES, $r)) return $this->invalid($err);
        DB::table('Maps')->insert(['Address' => $r->input('Address'), 'MapUrl' => $r->input('MapUrl'), 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        return redirect('/Admin/Map/Edit');
    }

    public function edit() { return $this->page('map.edit', DB::table('Maps')->first(['Id', 'Address', 'MapUrl'])); }

    public function editPost(Request $r)
    {
        if ($err = $this->check(self::RULES, $r)) return $this->invalid($err);
        $m = DB::table('Maps')->first();
        if (!$m) abort(500);
        DB::table('Maps')->where('Id', $m->Id)->update(['Address' => $r->input('Address'), 'MapUrl' => $r->input('MapUrl')]);
        return redirect('/Admin/Map/Edit');
    }
}
