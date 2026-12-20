<?php
namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;

class ContactMessageController extends AdminBase
{
    public function index() { return $this->page('contact-message.index', DB::table('ContactMessages')->orderByDesc('CreatedDate')->get()->all()); }

    public function detail($id)
    {
        $m = DB::table('ContactMessages')->where('Id', $this->int($id))->first();
        if (!$m) abort(404);
        return $this->page('contact-message.detail', $m);
    }

    public function deletePost($id)
    {
        if (!DB::table('ContactMessages')->where('Id', $this->int($id))->delete())
            return $this->toIndex('ContactMessage')->with('Error', 'Mesaj tapılmadı — artıq silinmiş ola bilər.');
        return $this->toIndex('ContactMessage');
    }
}
