<?php
namespace App\Http\Controllers\Admin;

use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubServiceController extends AdminBase
{
    private function freeCategoryExists(): bool
    {
        return DB::table('ServiceCategories as c')->whereNotExists(fn ($q) => $q->from('SubServices as s')->whereColumn('s.CategoryId', 'c.Id'))->exists();
    }

    private function categories(?int $current): array
    {
        return DB::table('ServiceCategories as c')
            ->where(fn ($w) => $w->whereNotExists(fn ($q) => $q->from('SubServices as s')->whereColumn('s.CategoryId', 'c.Id'))->orWhere('c.Id', $current ?? -1))
            ->orderBy('c.Id')->get(['c.Id', 'c.Name'])->all();
    }

    public function index()
    {
        $list = DB::table('SubServices as s')->leftJoin('ServiceCategories as c', 'c.Id', '=', 's.CategoryId')->orderBy('s.CategoryId')->orderBy('s.Id')
            ->get(['s.Id', 's.Title', 's.Description', 's.Video', 's.CategoryId', DB::raw("COALESCE(c.Name, '') as CategoryName")])->all();
        $seen = [];
        foreach ($list as $s) { $s->IsExtra = isset($seen[$s->CategoryId]); $seen[$s->CategoryId] = true; }
        return $this->page('sub-service.index', $list, ['HasFreeCategory' => $this->freeCategoryExists()]);
    }

    public function create(Request $r)
    {
        if (!$this->freeCategoryExists())
            return $this->toIndex('SubService')->with('Error', 'Bütün kateqoriyaların videosu var. Yeni video üçün əvvəlcə mövcud videolardan birini silin.');
        return $this->page('sub-service.create', (object)['Title' => '', 'Description' => '', 'CategoryId' => $this->int($r->query('categoryId'))], ['Categories' => $this->categories(null)]);
    }

    private function checkCategoryFree(int $categoryId, ?int $except, array &$err): void
    {
        if ($categoryId <= 0) { $err['CategoryId'] ??= 'Kateqoriya seçin'; return; }
        $busy = DB::table('SubServices')->where('CategoryId', $categoryId)->when($except, fn ($q) => $q->where('Id', '!=', $except))->exists();
        if ($busy) $err['CategoryId'] ??= 'Bu kateqoriyanın artıq videosu var. Hər kateqoriyada bir video ola bilər — mövcud videonu kateqoriyanın səhifəsindən dəyişin.';
    }

    private const RULES = ['Title' => ['required' => 'The Title field is required.'], 'Description' => ['required' => 'The Description field is required.']];

    public function createPost(Request $r)
    {
        $err = $this->check(self::RULES, $r);
        $this->checkCategoryFree($this->int($r->input('CategoryId')), null, $err);
        if (!$r->file('VideoFile')) $err['VideoFile'] ??= 'The VideoFile field is required.';
        $this->file($r, 'VideoFile', Upload::VIDEO, $err);
        if ($err) return $this->invalid($err);
        DB::table('SubServices')->insert(['Title' => $r->input('Title'), 'Description' => $r->input('Description'), 'Video' => Upload::save($r->file('VideoFile'), 'subvideos'),
            'CategoryId' => $this->int($r->input('CategoryId')), 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        return $this->toIndex('SubService');
    }

    public function edit($id)
    {
        $e = DB::table('SubServices')->where('Id', $this->int($id))->first();
        if (!$e) abort(404);
        return $this->page('sub-service.edit', (object)['Id' => $e->Id, 'Title' => $e->Title, 'Description' => $e->Description, 'ExistingVideo' => $e->Video, 'CategoryId' => $e->CategoryId],
            ['Categories' => $this->categories((int)$e->CategoryId)]);
    }

    public function editPost(Request $r)
    {
        $cur = DB::table('SubServices')->where('Id', $this->int($r->input('Id')))->first();
        if (!$cur) abort(404);
        $err = $this->check(self::RULES, $r);
        $cat = $this->int($r->input('CategoryId'));
        if ($cat !== (int)$cur->CategoryId) $this->checkCategoryFree($cat, (int)$cur->Id, $err);
        $f = $this->file($r, 'VideoFile', Upload::VIDEO, $err);
        if ($err) return $this->invalid($err);
        $upd = ['Title' => $r->input('Title'), 'Description' => $r->input('Description'), 'CategoryId' => $cat];
        if ($f) { $upd['Video'] = Upload::save($f, 'subvideos'); Upload::delete('subvideos', $cur->Video); }
        DB::table('SubServices')->where('Id', $cur->Id)->update($upd);
        return $this->toIndex('SubService');
    }

    public function movePost(Request $r, $id)
    {
        $e = DB::table('SubServices')->where('Id', $this->int($id))->first();
        if (!$e) abort(404);
        $catId = $this->int($r->input('categoryId'));
        $target = DB::table('ServiceCategories')->where('Id', $catId)->first();
        $back = $this->localUrl($r->input('returnUrl')) ? redirect($r->input('returnUrl')) : $this->toIndex('SubService');
        if (!$target) return $back->with('Error', 'Kateqoriya tapılmadı.');
        if (DB::table('SubServices')->where('CategoryId', $catId)->exists()) return $back->with('Error', "“{$target->Name}” kateqoriyasının artıq videosu var.");
        DB::table('SubServices')->where('Id', $e->Id)->update(['CategoryId' => $catId]);
        return $back->with('Success', "Video “{$target->Name}” kateqoriyasına köçürüldü.");
    }

    public function deletePost(Request $r, $id)
    {
        $e = DB::table('SubServices')->where('Id', $this->int($id))->first();
        if ($e) { Upload::delete('subvideos', $e->Video); DB::table('SubServices')->where('Id', $e->Id)->delete(); }
        if ($this->localUrl($r->input('returnUrl'))) return redirect($r->input('returnUrl'))->with('Success', 'Video silindi.');
        return $this->toIndex('SubService');
    }
}
