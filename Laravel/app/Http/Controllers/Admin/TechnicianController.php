<?php
namespace App\Http\Controllers\Admin;

use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TechnicianController extends AdminBase
{
    private const URL = 'Link düzgün deyil (https:// ilə başlamalıdır)';

    public function index() { return $this->page('technician.index', DB::table('Technicians')->where('IsDeleted', 0)->orderByDesc('Id')->get()->all()); }

    public function create() { return $this->page('technician.create', (object)['FullName' => '', 'Position' => '', 'Bio' => '', 'FacebookUrl' => '', 'InstagramUrl' => '', 'TiktokUrl' => '']); }

    private function validateForm(Request $r, bool $create): array
    {
        $err = $this->check([
            'FullName' => ['required' => 'Ad Soyadı daxil edin'], 'Position' => ['required' => 'Vəzifəni daxil edin'],
            'Bio' => ['max:300' => 'Təqdimat maksimum 300 simvol ola bilər'],
            'FacebookUrl' => ['url' => self::URL], 'InstagramUrl' => ['url' => self::URL], 'TiktokUrl' => ['url' => self::URL],
        ], $r);
        if ($create && !$r->file('Photo')) $err['Photo'] = 'Şəkil seçin';
        $this->file($r, 'Photo', Upload::IMAGE, $err);
        return $err;
    }

    private function row(Request $r): array
    {
        $bio = trim((string)$r->input('Bio'));
        return ['FullName' => $r->input('FullName'), 'Position' => $r->input('Position'), 'Bio' => $bio === '' ? null : $bio,
            'FacebookUrl' => (string)$r->input('FacebookUrl'), 'InstagramUrl' => (string)$r->input('InstagramUrl'), 'TiktokUrl' => (string)$r->input('TiktokUrl')];
    }

    public function createPost(Request $r)
    {
        if ($err = $this->validateForm($r, true)) return $this->invalid($err);
        DB::table('Technicians')->insert($this->row($r) + ['Image' => Upload::save($r->file('Photo'), 'technicians'), 'IsDeleted' => 0, 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        return $this->toIndex('Technician');
    }

    private function find($id): ?object { return DB::table('Technicians')->where('Id', $this->int($id))->where('IsDeleted', 0)->first(); }

    public function edit($id)
    {
        $t = $this->find($id);
        if (!$t) abort(404);
        return $this->page('technician.edit', (object)['Id' => $t->Id, 'FullName' => $t->FullName, 'Position' => $t->Position, 'Bio' => $t->Bio,
            'ExistingImage' => $t->Image, 'FacebookUrl' => $t->FacebookUrl, 'InstagramUrl' => $t->InstagramUrl, 'TiktokUrl' => $t->TiktokUrl]);
    }

    public function editPost(Request $r)
    {
        $t = $this->find($r->input('Id'));
        if (!$t) abort(404);
        if ($err = $this->validateForm($r, false)) return $this->invalid($err);
        $upd = $this->row($r);
        if ($f = $r->file('Photo')) { Upload::delete('technicians', $t->Image); $upd['Image'] = Upload::save($f, 'technicians'); }
        DB::table('Technicians')->where('Id', $t->Id)->update($upd);
        return $this->toIndex('Technician');
    }

    public function deletePost($id)
    {
        $t = $this->find($id);
        if (!$t) abort(404);
        Upload::delete('technicians', $t->Image);
        DB::table('Technicians')->where('Id', $t->Id)->update(['IsDeleted' => 1]);
        return $this->toIndex('Technician');
    }
}
