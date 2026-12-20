<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactController extends AdminBase
{
    private const URL = 'Link düzgün deyil (https:// ilə başlamalıdır)';
    private const COLS = ['Id', 'Address', 'Phone', 'Email', 'YouTube', 'Facebook', 'TikTok', 'WhatsApp', 'Weekdays', 'Weekend'];

    public function index() { return redirect('/Admin/Contact/Edit'); }

    private function validateForm(Request $r): array
    {
        return $this->check([
            'Address' => ['required' => 'Ünvanı daxil edin'], 'Phone' => ['required' => 'Telefonu daxil edin'],
            'Email' => ['required' => 'Email daxil edin', 'email' => 'Email düzgün deyil'],
            'YouTube' => ['url' => self::URL], 'Facebook' => ['url' => self::URL], 'TikTok' => ['url' => self::URL],
            'Weekdays' => ['required' => 'İş saatlarını daxil edin'], 'Weekend' => ['required' => 'İş saatlarını daxil edin'],
        ], $r);
    }

    private function row(Request $r): array
    {
        return ['Address' => $r->input('Address'), 'Phone' => $r->input('Phone'), 'Email' => $r->input('Email'),
            'YouTube' => (string)$r->input('YouTube'), 'Facebook' => (string)$r->input('Facebook'), 'TikTok' => (string)$r->input('TikTok'),
            'WhatsApp' => (string)$r->input('WhatsApp'), 'Weekdays' => $r->input('Weekdays'), 'Weekend' => $r->input('Weekend')];
    }

    public function create()
    {
        if (DB::table('ContactInfos')->exists()) return redirect('/Admin/Contact/Edit');
        return $this->page('contact.create', (object)array_fill_keys(self::COLS, ''));
    }

    public function createPost(Request $r)
    {
        if ($err = $this->validateForm($r)) return $this->invalid($err);
        DB::table('ContactInfos')->insert($this->row($r) + ['SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        \App\Support\Site::forget();
        return redirect('/Admin/Contact/Edit')->with('Success', 'Əlaqə məlumatları yaradıldı.');
    }

    public function edit()
    {
        $c = DB::table('ContactInfos')->first(self::COLS);
        if (!$c) return redirect('/Admin/Contact/Create');
        return $this->page('contact.edit', $c);
    }

    public function editPost(Request $r)
    {
        if ($err = $this->validateForm($r)) return $this->invalid($err);
        if (!DB::table('ContactInfos')->where('Id', $this->int($r->input('Id')))->exists()) return $this->invalid(['_' => 'Əlaqə məlumatı tapılmadı.']);
        DB::table('ContactInfos')->where('Id', $this->int($r->input('Id')))->update($this->row($r));
        \App\Support\Site::forget();
        return redirect('/Admin/Contact/Edit')->with('Success', 'Əlaqə məlumatları yeniləndi.');
    }
}
