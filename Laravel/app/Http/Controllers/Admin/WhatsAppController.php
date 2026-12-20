<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WhatsAppController extends AdminBase
{
    private const RULES = ['PhoneNumber' => ['required' => 'WhatsApp nömrəsini daxil edin', 'regex:/^\+?[0-9\s]{7,20}$/' => 'Nömrə düzgün deyil'],
        'Message' => ['required' => 'Hazır mesajı daxil edin']];

    public function index() { return $this->page('whats-app.index', DB::table('WhatsappSettings')->first()); }

    public function create() { return $this->page('whats-app.create', (object)['Id' => 0, 'PhoneNumber' => '', 'Message' => '']); }

    public function createPost(Request $r)
    {
        if ($err = $this->check(self::RULES, $r)) return $this->invalid($err);
        DB::table('WhatsappSettings')->insert(['PhoneNumber' => $r->input('PhoneNumber'), 'Message' => $r->input('Message'), 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        \App\Support\Site::forget();
        return $this->toIndex('WhatsApp');
    }

    public function edit() { return $this->page('whats-app.edit', DB::table('WhatsappSettings')->first()); }

    public function editPost(Request $r)
    {
        if ($err = $this->check(self::RULES, $r)) return $this->invalid($err);
        DB::table('WhatsappSettings')->where('Id', $this->int($r->input('Id')))->update(['PhoneNumber' => $r->input('PhoneNumber'), 'Message' => $r->input('Message')]);
        \App\Support\Site::forget();
        return $this->toIndex('WhatsApp');
    }

    public function deletePost($id)
    {
        $d = DB::table('WhatsappSettings')->first();
        if (!$d || $d->Id != $this->int($id)) abort(404);
        DB::table('WhatsappSettings')->where('Id', $d->Id)->delete();
        \App\Support\Site::forget();
        return $this->toIndex('WhatsApp');
    }
}
