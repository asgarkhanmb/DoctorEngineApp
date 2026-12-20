<?php
namespace App\Http\Controllers\Admin;

use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AboutController extends AdminBase
{
    private const EXT = ['.mp4', '.mov', '.avi', '.mkv', '.webm', '.wmv', '.flv'];

    public function index() { return $this->page('about.index', DB::table('Abouts')->orderByDesc('CreatedDate')->get()->all()); }

    private function find($id): object
    {
        $a = DB::table('Abouts')->where('Id', $this->int($id))->first();
        if (!$a) abort(404);
        return $a;
    }

    public function details($id) { return $this->page('about.details', $this->find($id)); }

    public function create() { return $this->page('about.create', (object)['Title' => '', 'Description' => '']); }

    /** Saves the video (service rules: extension list + 1 GB) or returns an error. */
    private function video(Request $r, array &$err): ?string
    {
        $f = $r->file('VideoFile');
        if (!$f) return null;
        if ($e = Upload::error($f, Upload::VIDEO)) { $err['VideoFile'] = $e; return null; }
        if (!in_array(Upload::ext($f), self::EXT, true)) { $err['_'] = 'Dəstəklənməyən video formatı.'; return null; }
        return '/uploads/about/' . Upload::save($f, 'about');
    }

    public function createPost(Request $r)
    {
        $err = $this->check(['Title' => ['max:200' => 'Başlıq maksimum 200 simvol ola bilər']], $r);
        if (!$r->file('VideoFile')) $err['VideoFile'] = 'Video seçin.';
        if ($err) return $this->invalid($err);
        $path = $this->video($r, $err);
        if ($err) return $this->invalid($err);
        DB::table('Abouts')->insert(['Title' => $r->input('Title'), 'Description' => $r->input('Description'), 'VideoPath' => $path,
            'SoftDeleted' => 0, 'CreatedDate' => gmdate('Y-m-d H:i:s')]);
        return $this->toIndex('About');
    }

    public function edit($id)
    {
        $a = $this->find($id);
        return $this->page('about.edit', (object)['Id' => $a->Id, 'Title' => $a->Title, 'Description' => $a->Description, 'CurrentVideo' => $a->VideoPath]);
    }

    public function editPost(Request $r)
    {
        $a = DB::table('Abouts')->where('Id', $this->int($r->input('Id')))->first();
        $err = $this->check(['Title' => ['max:200' => 'Başlıq maksimum 200 simvol ola bilər']], $r);
        if (!$a) $err['_'] = 'Haqqımızda məlumatı tapılmadı.';
        if ($err) return $this->invalid($err);
        $path = $this->video($r, $err);
        if ($err) return $this->invalid($err);
        $upd = ['Title' => $r->input('Title'), 'Description' => $r->input('Description'), 'CreatedDate' => gmdate('Y-m-d H:i:s')];
        if ($path) { Upload::deleteUrl($a->VideoPath); $upd['VideoPath'] = $path; }
        DB::table('Abouts')->where('Id', $a->Id)->update($upd);
        return $this->toIndex('About');
    }

    public function delete($id) { return $this->page('about.delete', $this->find($id)); }

    public function deletePost($id)
    {
        $a = DB::table('Abouts')->where('Id', $this->int($id))->first();
        if (!$a) return $this->toIndex('About')->with('Error', 'Haqqımızda məlumatı tapılmadı.');
        Upload::deleteUrl($a->VideoPath);
        DB::table('Abouts')->where('Id', $a->Id)->delete();
        return $this->toIndex('About');
    }
}
