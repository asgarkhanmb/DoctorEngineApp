<?php
namespace App\Http\Controllers\Admin;

use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SliderController extends AdminBase
{
    public function index()
    {
        return $this->page('slider.index', DB::table('Sliders')->where('SoftDeleted', 0)->orderBy('Id')->get()->all());
    }

    public function create() { return $this->page('slider.create', (object)['Id' => 0, 'Title' => '', 'Subtitle' => '', 'ExistingImage1' => null, 'ExistingImage2' => null]); }

    private function validateForm(Request $r, bool $create): array
    {
        $err = $this->check([
            'Title' => ['required' => 'Kiçik başlığı daxil edin', 'max:60' => 'Kiçik başlıq maksimum 60 simvol ola bilər'],
            'Subtitle' => ['required' => 'Əsas başlığı daxil edin', 'max:120' => 'Əsas başlıq maksimum 120 simvol ola bilər'],
        ], $r);
        $this->file($r, 'ImageFile1', Upload::IMAGE, $err);
        $this->file($r, 'ImageFile2', Upload::IMAGE, $err);
        if ($create && !$r->file('ImageFile1')) $err['ImageFile1'] ??= 'Fon şəkli məcburidir';
        return $err;
    }

    public function createPost(Request $r)
    {
        if ($err = $this->validateForm($r, true)) return $this->invalid($err);
        $img1 = Upload::save($r->file('ImageFile1'), 'sliders');
        $img2 = $r->file('ImageFile2') ? Upload::save($r->file('ImageFile2'), 'sliders') : null;
        DB::table('Sliders')->insert(['Title' => trim($r->input('Title')), 'Subtitle' => trim($r->input('Subtitle')), 'Image1' => $img1, 'Image2' => $img2, 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        return $this->toIndex('Slider');
    }

    public function edit($id)
    {
        $s = DB::table('Sliders')->where('Id', $this->int($id))->where('SoftDeleted', 0)->first();
        if (!$s) abort(404);
        return $this->page('slider.edit', (object)['Id' => $s->Id, 'Title' => $s->Title, 'Subtitle' => $s->Subtitle, 'ExistingImage1' => $s->Image1, 'ExistingImage2' => $s->Image2]);
    }

    public function editPost(Request $r)
    {
        $s = DB::table('Sliders')->where('Id', $this->int($r->input('Id')))->where('SoftDeleted', 0)->first();
        if (!$s) abort(404);
        if ($err = $this->validateForm($r, false)) return $this->invalid($err);
        $upd = ['Title' => trim($r->input('Title')), 'Subtitle' => trim($r->input('Subtitle'))];
        $old = [];
        if ($f = $r->file('ImageFile1')) { $old[] = $s->Image1; $upd['Image1'] = Upload::save($f, 'sliders'); }
        if ($f = $r->file('ImageFile2')) { $old[] = $s->Image2; $upd['Image2'] = Upload::save($f, 'sliders'); }
        elseif ($this->bool($r->input('RemoveImage2')) && $s->Image2) { $old[] = $s->Image2; $upd['Image2'] = null; }
        DB::table('Sliders')->where('Id', $s->Id)->update($upd);
        foreach ($old as $o) Upload::delete('sliders', $o);
        return $this->toIndex('Slider');
    }

    public function deletePost($id)
    {
        $s = DB::table('Sliders')->where('Id', $this->int($id))->first();
        if ($s) {
            DB::table('Sliders')->where('Id', $s->Id)->delete();
            Upload::delete('sliders', $s->Image1);
            Upload::delete('sliders', $s->Image2);
        }
        return $this->toIndex('Slider');
    }
}
