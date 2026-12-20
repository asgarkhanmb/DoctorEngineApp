<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactPhoneController extends AdminBase
{
    private const RULES = ['Subtitle' => ['required' => 'Kiçik başlığı daxil edin'], 'Title' => ['required' => 'Başlığı daxil edin'],
        'Description' => ['required' => 'Mətni daxil edin'], 'PhoneNumber' => ['required' => 'Telefon nömrəsini daxil edin']];

    public function index() { return $this->page('contact-phone.index', DB::table('ContactPhones')->orderByDesc('Id')->get(['Id', 'Subtitle', 'Title', 'Description', 'PhoneNumber'])->all()); }

    public function create() { return $this->page('contact-phone.create', (object)['Id' => 0, 'Subtitle' => '', 'Title' => '', 'Description' => '', 'PhoneNumber' => '']); }

    private function row(Request $r): array { return $r->only(['Subtitle', 'Title', 'Description', 'PhoneNumber']); }

    public function createPost(Request $r)
    {
        if ($err = $this->check(self::RULES, $r)) return $this->invalid($err);
        DB::table('ContactPhones')->insert($this->row($r) + ['SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        return $this->toIndex('ContactPhone');
    }

    public function edit($id)
    {
        $p = DB::table('ContactPhones')->where('Id', $this->int($id))->first(['Id', 'Subtitle', 'Title', 'Description', 'PhoneNumber']);
        if (!$p) abort(404);
        return $this->page('contact-phone.edit', $p);
    }

    public function editPost(Request $r)
    {
        if ($err = $this->check(self::RULES, $r)) return $this->invalid($err);
        DB::table('ContactPhones')->where('Id', $this->int($r->input('Id')))->update($this->row($r));
        return $this->toIndex('ContactPhone');
    }

    public function deletePost($id)
    {
        DB::table('ContactPhones')->where('Id', $this->int($id))->delete();
        return $this->toIndex('ContactPhone');
    }
}
