<?php
namespace App\Http\Controllers\Admin;

use App\Support\Site;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SiteSettingController extends AdminBase
{
    public function index()
    {
        $s = Site::settings();
        return $this->page('site-setting.index', (object)['SiteName' => $s->SiteName, 'LogoIcon' => $s->LogoIcon, 'ExistingLogo' => $s->LogoImage]);
    }

    public function indexPost(Request $r)
    {
        $err = $this->check(['SiteName' => ['required' => 'Saytın adını daxil edin', 'min:2' => 'Ad 2–60 simvol olmalıdır', 'max:60' => 'Ad 2–60 simvol olmalıdır'],
            'LogoIcon' => ['required' => 'İkon seçin']], $r);
        if (!isset(Site::ICONS[(string)$r->input('LogoIcon')])) $err['LogoIcon'] ??= 'Siyahıdan ikon seçin';
        $logo = $this->file($r, 'LogoFile', Upload::IMAGE, $err);
        if ($err) return $this->invalid($err);

        $e = DB::table('SiteSettings')->orderBy('Id')->first();
        $row = ['SiteName' => trim($r->input('SiteName')), 'LogoIcon' => $r->input('LogoIcon')];
        $old = null;
        if ($logo) { $old = $e->LogoImage ?? null; $row['LogoImage'] = Upload::save($logo, 'site'); }
        elseif ($this->bool($r->input('RemoveLogo'))) { $old = $e->LogoImage ?? null; $row['LogoImage'] = null; }
        if ($e) DB::table('SiteSettings')->where('Id', $e->Id)->update($row);
        else DB::table('SiteSettings')->insert($row + ['SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        Site::forget();
        if ($old) Upload::delete('site', $old);
        return redirect('/Admin/SiteSetting')->with('Success', 'Sayt ayarları yadda saxlanıldı. Dəyişiklik bütün səhifələrdə dərhal görünür.');
    }
}
