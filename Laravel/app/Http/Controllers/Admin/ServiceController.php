<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ServiceController extends AdminBase
{
    private const RULES = ['Name' => ['required' => 'Xidmətin adını daxil edin', 'max:100' => 'Ad maksimum 100 simvol ola bilər']];

    public function index() { return $this->page('service.index', DB::table('Services')->get(['Id', 'Name'])->all()); }

    public function create() { return $this->page('service.create', (object)['Id' => 0, 'Name' => '']); }

    public function createPost(Request $r)
    {
        if ($err = $this->check(self::RULES, $r)) return $this->invalid($err);
        DB::table('Services')->insert(['Name' => $r->input('Name'), 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        return $this->toIndex('Service');
    }

    public function edit($id)
    {
        $s = DB::table('Services')->where('Id', $this->int($id))->first(['Id', 'Name']);
        if (!$s) abort(404);
        return $this->page('service.edit', $s);
    }

    public function editPost(Request $r)
    {
        if ($err = $this->check(self::RULES, $r)) return $this->invalid($err);
        $n = DB::table('Services')->where('Id', $this->int($r->input('Id')))->update(['Name' => $r->input('Name')]);
        if (!DB::table('Services')->where('Id', $this->int($r->input('Id')))->exists()) return $this->invalid(['_' => 'Xidmət tapılmadı — artıq silinmiş ola bilər.']);
        return $this->toIndex('Service');
    }

    public function deletePost($id)
    {
        DB::table('Services')->where('Id', $this->int($id))->delete();
        return $this->toIndex('Service');
    }
}
