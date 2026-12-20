<?php
namespace App\Http\Controllers\Admin;

use App\Support\InformIcons;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InformController extends AdminBase
{
    public function index() { return $this->page('inform.index', DB::table('Informs')->get()->all()); }

    public function create() { return $this->page('inform.create', (object)['Title' => '', 'Description' => '']); }

    public function createPost(Request $r)
    {
        $err = [];
        [$fa, $icon] = $this->iconInput($r, $err);
        if (!$fa && !$r->file('Icon')) $err['Icon'] = $r->input('IconMode') === 'upload' ? 'Şəkil seçin' : 'İkon seçin';
        $err += $this->check(['Title' => ['required' => 'The Title field is required.'], 'Description' => ['required' => 'The Description field is required.']], $r);
        if ($err) return $this->invalid($err);
        DB::table('Informs')->insert(['Icon' => $fa ?? '/uploads/inform/' . Upload::save($icon, 'inform'), 'Title' => $r->input('Title'),
            'Description' => $r->input('Description'), 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        return $this->toIndex('Inform');
    }

    public function edit($id)
    {
        $i = DB::table('Informs')->where('Id', $this->int($id))->first();
        if (!$i) abort(404);
        return $this->page('inform.edit', (object)['Id' => $i->Id, 'CurrentIcon' => $i->Icon, 'Title' => $i->Title, 'Description' => $i->Description]);
    }

    public function editPost(Request $r)
    {
        $i = DB::table('Informs')->where('Id', $this->int($r->input('Id')))->first();
        if (!$i) abort(404);
        $err = [];
        [$fa, $icon] = $this->iconInput($r, $err);
        // "Öz şəklim" seçilib, amma nə yeni şəkil var, nə də köhnə şəkil (əvvəl hazır ikon idi)
        if (!$fa && !$icon && $r->input('IconMode') === 'upload' && InformIcons::isFa($i->Icon)) $err['Icon'] = 'Şəkil seçin';
        $err += $this->check(['Title' => ['required' => 'The Title field is required.'], 'Description' => ['required' => 'The Description field is required.']], $r);
        if ($err) return $this->invalid($err);
        $upd = ['Title' => $r->input('Title'), 'Description' => $r->input('Description')];
        if ($fa) $upd['Icon'] = $fa;
        elseif ($icon) $upd['Icon'] = '/uploads/inform/' . Upload::save($icon, 'inform');
        // köhnə yüklənmiş şəkil artıq istifadə olunmursa — silinir
        if (isset($upd['Icon']) && $upd['Icon'] !== $i->Icon && !InformIcons::isFa($i->Icon)) Upload::deleteUrl($i->Icon);
        DB::table('Informs')->where('Id', $i->Id)->update($upd);
        return $this->toIndex('Inform');
    }

    /**
     * Formdan ikon: "Hazır ikonlar" rejimində seçilmiş ikon ("fa:..."), "Öz şəklim" rejimində yüklənən fayl.
     * @return array{0: ?string, 1: mixed}  [fa-ikon, fayl]
     */
    private function iconInput(Request $r, array &$err): array
    {
        if ($r->input('IconMode', 'pick') === 'pick') return [InformIcons::fromInput($r->input('IconClass')), null];
        return [null, $this->file($r, 'Icon', Upload::IMAGE, $err)];
    }

    public function deletePost($id)
    {
        $i = DB::table('Informs')->where('Id', $this->int($id))->first();
        if (!$i) abort(404);
        if (!InformIcons::isFa($i->Icon)) Upload::deleteUrl($i->Icon);
        DB::table('Informs')->where('Id', $i->Id)->delete();
        return $this->toIndex('Inform');
    }
}
