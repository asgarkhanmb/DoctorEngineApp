<?php
namespace App\Http\Controllers\Admin;

use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryController extends AdminBase
{
    public const MAX_COUNT = 6;
    public const PRESETS = ['screwdriver-wrench' => 'Təmir', 'wrench' => 'Açar', 'toolbox' => 'Alətlər', 'hammer' => 'Çəkic', 'oil-can' => 'Yağ dəyişmə',
        'droplet' => 'Mayelər', 'filter' => 'Filtr', 'gas-pump' => 'Yanacaq', 'car' => 'Avtomobil', 'car-side' => 'Avtomobil (yan)',
        'car-on' => 'Mühərrik işə salma', 'truck-pickup' => 'Pikap / yük', 'car-burst' => 'Kuzov / qəza', 'spray-can-sparkles' => 'Rəngləmə',
        'paint-roller' => 'Boya', 'soap' => 'Yuma', 'gears' => 'Mühərrik / sürətlər qutusu', 'gauge-high' => 'Cihazlar paneli',
        'stethoscope' => 'Diaqnostika', 'magnifying-glass' => 'Yoxlama', 'clipboard-check' => 'Texniki baxış', 'microchip' => 'Elektronika / ECU',
        'laptop-code' => 'Kompüter diaqnostikası', 'car-battery' => 'Akkumulyator', 'bolt' => 'Elektrik', 'plug' => 'Elektrik naqilləri',
        'lightbulb' => 'İşıqlar', 'fire' => 'Alışma sistemi', 'snowflake' => 'Kondisioner', 'fan' => 'Soyutma / ventilyator',
        'temperature-high' => 'Hərarət', 'key' => 'Açar / immobilayzer', 'shield-halved' => 'Zəmanət / qoruma', 'road' => 'Yol / təkər'];

    public static function validPreset(?string $k): bool { return $k !== null && $k !== '' && isset(self::PRESETS[$k]); }

    public function index()
    {
        $cats = DB::table('ServiceCategories')->orderBy('Id')->get(['Id', 'Name', 'Icon'])->all();
        $subs = DB::table('SubServices')->orderBy('Id')->get(['Id', 'Title', 'Video', 'CategoryId'])->groupBy('CategoryId');
        foreach ($cats as $c) $c->SubServices = isset($subs[$c->Id]) ? $subs[$c->Id]->all() : [];
        return $this->page('category.index', $cats);
    }

    private function limitReached(): bool { return DB::table('ServiceCategories')->count() >= self::MAX_COUNT; }
    private function limitRedirect() { return $this->toIndex('Category')->with('Error', 'Maksimum ' . self::MAX_COUNT . ' kateqoriya ola bilər. Yenisini əlavə etmək üçün əvvəlcə birini silin.'); }

    public function create()
    {
        if ($this->limitReached()) return $this->limitRedirect();
        return $this->page('category.create', (object)['Name' => '', 'PresetIcon' => null, 'VideoTitle' => '', 'VideoDescription' => '']);
    }

    private function validateForm(Request $r, bool $requiredIcon, bool $hasExisting): array
    {
        $err = $this->check(['Name' => ['required' => 'Kateqoriyanın adını daxil edin', 'max:100' => 'Ad maksimum 100 simvol ola bilər'],
            'VideoTitle' => ['max:150' => 'Başlıq maksimum 150 simvol ola bilər'], 'VideoDescription' => ['max:1000' => 'Təsvir maksimum 1000 simvol ola bilər']], $r);
        $this->file($r, 'IconFile', Upload::IMAGE, $err);
        $this->file($r, 'VideoFile', Upload::VIDEO, $err);
        $preset = (string)$r->input('PresetIcon');
        if ($preset !== '' && !self::validPreset($preset)) $err['PresetIcon'] ??= 'Seçilən ikon tapılmadı';
        elseif ($requiredIcon && !$r->file('IconFile') && $preset === '') $err['PresetIcon'] ??= 'Hazır ikonlardan birini seçin və ya öz ikonunuzu yükləyin';
        $removing = $this->bool($r->input('RemoveVideo'));
        $title = trim((string)$r->input('VideoTitle')); $desc = trim((string)$r->input('VideoDescription'));
        if (!$removing && ($r->file('VideoFile') || $hasExisting)) {
            if ($title === '') $err['VideoTitle'] ??= 'Videonun başlığını daxil edin';
            if ($desc === '') $err['VideoDescription'] ??= 'Videonun təsvirini daxil edin';
        } elseif (!$removing && ($title !== '' || $desc !== '')) $err['VideoFile'] ??= 'Başlıq yazmısınız — video faylını da seçin';
        return $err;
    }

    private function saveIcon(Request $r): ?string
    {
        if ($f = $r->file('IconFile')) return Upload::save($f, 'categories');
        $p = (string)$r->input('PresetIcon');
        if (!self::validPreset($p)) return null;
        $src = public_path('img/category-icons/' . $p . '.png');
        if (!is_file($src)) return null;
        $dir = Upload::root('categories');
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $name = \Illuminate\Support\Str::uuid() . '.png';
        copy($src, $dir . '/' . $name);
        return $name;
    }

    public function createPost(Request $r)
    {
        if ($this->limitReached()) return $this->limitRedirect();
        if ($err = $this->validateForm($r, true, false)) return $this->invalid($err);
        DB::transaction(function () use ($r) {
            $id = DB::table('ServiceCategories')->insertGetId(['Name' => trim($r->input('Name')), 'Icon' => $this->saveIcon($r) ?? '', 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
            if ($f = $r->file('VideoFile'))
                DB::table('SubServices')->insert(['Title' => trim($r->input('VideoTitle')), 'Description' => trim($r->input('VideoDescription')),
                    'Video' => Upload::save($f, 'subvideos'), 'CategoryId' => $id, 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        });
        return $this->toIndex('Category');
    }

    /** CategoryEditVM */
    private function editModel(int $id): ?object
    {
        $e = DB::table('ServiceCategories')->where('Id', $id)->first();
        if (!$e) return null;
        $subs = DB::table('SubServices')->where('CategoryId', $id)->orderBy('Id')->get()->all();
        $p = $subs[0] ?? null;
        return (object)['Id' => $e->Id, 'Name' => $e->Name, 'ExistingIcon' => $e->Icon, 'PresetIcon' => null,
            'VideoId' => $p?->Id, 'VideoTitle' => $p?->Title, 'VideoDescription' => $p?->Description, 'ExistingVideo' => $p?->Video,
            'ExtraVideos' => array_map(fn ($s) => (object)['Id' => $s->Id, 'Title' => $s->Title, 'Video' => $s->Video], array_slice($subs, 1)),
            'EmptyCategories' => DB::table('ServiceCategories as c')->where('c.Id', '!=', $id)
                ->whereNotExists(fn ($q) => $q->from('SubServices as s')->whereColumn('s.CategoryId', 'c.Id'))->orderBy('c.Id')->get(['c.Id', 'c.Name'])->all()];
    }

    public function edit($id)
    {
        $vm = $this->editModel($this->int($id));
        if (!$vm) abort(404);
        return $this->page('category.edit', $vm);
    }

    public function editPost(Request $r)
    {
        $cur = $this->editModel($this->int($r->input('Id')));
        if (!$cur) abort(404);
        if ($err = $this->validateForm($r, false, $cur->VideoId !== null)) return $this->invalid($err);
        $old = [];
        DB::transaction(function () use ($r, $cur, &$old) {
            $upd = ['Name' => trim($r->input('Name'))];
            if ($icon = $this->saveIcon($r)) { if ($cur->ExistingIcon) $old[] = ['categories', $cur->ExistingIcon]; $upd['Icon'] = $icon; }
            DB::table('ServiceCategories')->where('Id', $cur->Id)->update($upd);
            if ($cur->VideoId && $this->bool($r->input('RemoveVideo'))) {
                if ($cur->ExistingVideo) $old[] = ['subvideos', $cur->ExistingVideo];
                DB::table('SubServices')->where('Id', $cur->VideoId)->delete();
            } elseif ($cur->VideoId) {
                $u = ['Title' => trim($r->input('VideoTitle') ?? $cur->VideoTitle), 'Description' => trim($r->input('VideoDescription') ?? $cur->VideoDescription)];
                if ($f = $r->file('VideoFile')) { if ($cur->ExistingVideo) $old[] = ['subvideos', $cur->ExistingVideo]; $u['Video'] = Upload::save($f, 'subvideos'); }
                DB::table('SubServices')->where('Id', $cur->VideoId)->update($u);
            } elseif ($f = $r->file('VideoFile')) {
                DB::table('SubServices')->insert(['Title' => trim($r->input('VideoTitle')), 'Description' => trim($r->input('VideoDescription')),
                    'Video' => Upload::save($f, 'subvideos'), 'CategoryId' => $cur->Id, 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
            }
        });
        foreach ($old as [$folder, $name]) Upload::delete($folder, $name);
        return redirect('/Admin/Category/Edit/' . $cur->Id);
    }

    public function deletePost($id)
    {
        $e = DB::table('ServiceCategories')->where('Id', $this->int($id))->first();
        if (!$e) return $this->toIndex('Category');
        $videos = DB::table('SubServices')->where('CategoryId', $e->Id)->pluck('Video')->all();
        DB::transaction(function () use ($e) {
            DB::table('SubServices')->where('CategoryId', $e->Id)->delete();
            DB::table('ServiceCategories')->where('Id', $e->Id)->delete();
        });
        foreach ($videos as $v) Upload::delete('subvideos', $v);
        Upload::delete('categories', $e->Icon);
        return $this->toIndex('Category');
    }
}
