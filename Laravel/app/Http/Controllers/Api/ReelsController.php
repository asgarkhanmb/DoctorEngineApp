<?php
namespace App\Http\Controllers\Api;

use App\Services\AppNotifier;
use App\Support\Me;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReelsController extends ApiBase
{
    private const MAX_VIDEO_BYTES = 500 * 1024 * 1024;
    private const VIDEO_EXT = ['.mp4', '.mov', '.m4v', '.webm'];
    public const STICKERS = ['fire' => '🔥', 'love' => '😍', 'clap' => '👏', 'laugh' => '😂', 'wow' => '😮', 'cry' => '😢', 'heart' => '❤️',
        'like' => '👍', 'hundred' => '💯', 'car' => '🚗', 'wrench' => '🔧', 'race' => '🏁'];
    private array $likedComments = [];

    private function isAdmin(): bool { return Me::isAdmin(); }
    private function notFound() { return $this->fail(404, $this->t('Video tapılmadı.')); }

    /** az culture lower-case (I → ı, İ → i) */
    private static function lower(string $s): string { return mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $s)); }

    public static function extractTags(?string $caption): array
    {
        if (!$caption) return [];
        preg_match_all('/#([\p{L}\p{N}_]{1,50})/u', $caption, $m);
        return array_slice(array_values(array_unique(array_map([self::class, 'lower'], $m[1]))), 0, 15);
    }

    private static function normalizeTag(?string $t): ?string
    {
        $t = ltrim(trim((string)$t), '#');
        return $t === '' ? null : self::lower(mb_substr($t, 0, 50));
    }

    private static function clean(?string $t, int $max): ?string
    {
        $t = trim((string)$t);
        return $t === '' ? null : mb_substr($t, 0, $max);
    }

    private function syncTags(int $id, ?string $caption): void
    {
        DB::table('ReelTags')->where('ReelId', $id)->delete();
        foreach (self::extractTags($caption) as $t) DB::table('ReelTags')->insert(['ReelId' => $id, 'Tag' => $t]);
    }

    private function users(array $names): array
    {
        $names = array_values(array_unique(array_map('mb_strtoupper', array_filter($names))));
        $out = [];
        if ($names) foreach (DB::table('AspNetUsers')->whereIn('NormalizedUserName', $names)->get(['UserName', 'FullName', 'ProfileImage']) as $u)
            $out[mb_strtoupper($u->UserName)] = ['name' => $u->FullName ?? $u->UserName, 'avatar' => empty($u->ProfileImage) ? null : '/uploads/avatars/' . $u->ProfileImage];
        return $out;
    }

    private function dtos(array $reels): array
    {
        $ids = array_map(fn ($r) => (int)$r->Id, $reels);
        $me = $this->me();
        $liked = $me && $ids ? array_flip(DB::table('ReelLikes')->whereIn('ReelId', $ids)->where('UserName', $me)->pluck('ReelId')->all()) : [];
        $saved = $me && $ids ? array_flip(DB::table('ReelSaves')->whereIn('ReelId', $ids)->where('UserName', $me)->pluck('ReelId')->all()) : [];
        $users = $this->users(array_map(fn ($r) => $r->AuthorUserName, $reels));
        $admin = $this->isAdmin();
        $site = rtrim(config('app.url') ?: 'https://doctorengine.az', '/');
        return array_map(function ($r) use ($liked, $saved, $users, $admin, $site) {
            $u = $users[mb_strtoupper($r->AuthorUserName)] ?? null;
            return ['id' => (int)$r->Id, 'videoUrl' => '/uploads/reels/' . $r->VideoPath, 'caption' => $r->Caption,
                'author' => trim((string)($u['name'] ?? '')) === '' ? 'DoctorEngine' : $u['name'], 'authorAvatarUrl' => $u['avatar'] ?? null,
                'createdAt' => self::iso($r->CreatedDate), 'likes' => (int)$r->LikeCount, 'comments' => (int)$r->CommentCount, 'views' => (int)$r->ViewCount,
                'liked' => isset($liked[$r->Id]), 'canDelete' => $admin, 'saved' => isset($saved[$r->Id]), 'tags' => self::extractTags($r->Caption),
                'shareUrl' => "$site/reel/?id={$r->Id}"];
        }, $reels);
    }

    public function feed(Request $r)
    {
        $take = max(1, min(30, (int)($r->query('take') ?? 10)));
        $q = DB::table('Reels')->where('SoftDeleted', 0);
        if ($t = self::normalizeTag($r->query('tag'))) $q->whereExists(fn ($x) => $x->from('ReelTags')->whereColumn('ReelTags.ReelId', 'Reels.Id')->where('ReelTags.Tag', $t));
        if ((int)$r->query('before') > 0) $q->where('Id', '<', (int)$r->query('before'));
        $rows = $q->orderByDesc('Id')->limit($take + 1)->get()->all();
        $hasMore = count($rows) > $take;
        if ($hasMore) array_pop($rows);
        return $this->json(['items' => $this->dtos($rows), 'hasMore' => $hasMore]);
    }

    private function reel($id): ?object { return DB::table('Reels')->where('Id', (int)$id)->where('SoftDeleted', 0)->first(); }

    public function get($id) { $r = $this->reel($id); return $r ? $this->json($this->dtos([$r])[0]) : $this->notFound(); }

    public function view($id) { DB::table('Reels')->where('Id', (int)$id)->where('SoftDeleted', 0)->increment('ViewCount'); return $this->noContent(); }

    public function create(Request $r)
    {
        $f = $r->file('file');
        if (!$f || !$f->isValid() || $f->getSize() === 0) return $this->fail(400, $this->t('Video faylı seçin.'));
        if ($f->getSize() > self::MAX_VIDEO_BYTES) return $this->fail(400, $this->t('Video 500 MB-dan böyük ola bilməz.'));
        $ext = Upload::ext($f);
        if (!in_array($ext, self::VIDEO_EXT, true) || !Upload::signatureMatches($f->getRealPath(), $ext))
            return $this->fail(400, $this->t('Yalnız video faylı (mp4, mov, webm) yükləmək olar.'));
        $caption = self::clean($r->input('caption'), 2200);
        $id = DB::table('Reels')->insertGetId(['VideoPath' => Upload::save($f, 'reels'), 'Caption' => $caption, 'AuthorUserName' => $this->me(),
            'LikeCount' => 0, 'CommentCount' => 0, 'ViewCount' => 0, 'SoftDeleted' => 0, 'CreatedDate' => now_az()]);
        $this->syncTags($id, $caption);
        return $this->json($this->dtos([$this->reel($id)])[0]);
    }

    public function update(Request $r, $id)
    {
        $reel = $this->reel($id);
        if (!$reel) return $this->notFound();
        $caption = self::clean($r->input('caption'), 2200);
        DB::table('Reels')->where('Id', $reel->Id)->update(['Caption' => $caption]);
        $this->syncTags((int)$reel->Id, $caption);
        return $this->json($this->dtos([$this->reel($id)])[0]);
    }

    public function delete($id)
    {
        $reel = $this->reel($id);
        if (!$reel) return $this->notFound();
        $id = (int)$reel->Id;
        DB::transaction(function () use ($id) {
            DB::table('Reels')->where('Id', $id)->update(['SoftDeleted' => 1]);
            DB::table('ReelLikes')->where('ReelId', $id)->delete();
            DB::table('ReelCommentLikes')->whereIn('CommentId', DB::table('ReelComments')->where('ReelId', $id)->select('Id'))->delete();
            DB::table('ReelComments')->where('ReelId', $id)->delete();
            DB::table('Notifications')->where('ReelId', $id)->delete();
            DB::table('ReelSaves')->where('ReelId', $id)->delete();
            DB::table('ReelTags')->where('ReelId', $id)->delete();
        });
        Upload::delete('reels', $reel->VideoPath);
        return $this->noContent();
    }

    private function wanted(Request $r, bool $exists, string $key): bool
    {
        $v = $r->query($key);
        return $v === null ? !$exists : filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    private function notify(string $to, string $type, int $reelId, ?int $commentId, ?string $snippet): void
    {
        if ($me = $this->me()) AppNotifier::notify($to, $type, $me, $reelId, $commentId, $snippet);
    }

    public function like(Request $r, $id)
    {
        $reel = $this->reel($id);
        if (!$reel) return $this->notFound();
        $me = $this->me();
        $exists = DB::table('ReelLikes')->where('ReelId', $reel->Id)->where('UserName', $me)->exists();
        $want = $this->wanted($r, $exists, 'like');
        if ($want && !$exists) DB::table('ReelLikes')->insertOrIgnore(['ReelId' => $reel->Id, 'UserName' => $me, 'CreatedDate' => now_az()]);
        elseif (!$want && $exists) DB::table('ReelLikes')->where('ReelId', $reel->Id)->where('UserName', $me)->delete();
        $count = DB::table('ReelLikes')->where('ReelId', $reel->Id)->count();
        DB::table('Reels')->where('Id', $reel->Id)->update(['LikeCount' => $count]);
        if ($want && !$exists) $this->notify($reel->AuthorUserName, 'reel_like', (int)$reel->Id, null, null);
        elseif (!$want && $exists) DB::table('Notifications')->where('Type', 'reel_like')->where('ReelId', $reel->Id)->where('ActorUserName', $me)->delete();
        return $this->json(['liked' => $want, 'likes' => $count]);
    }

    private static function snippet(object $c): string
    {
        $s = self::STICKERS[$c->Sticker ?? ''] ?? $c->Text;
        return mb_strlen($s) > 120 ? mb_substr($s, 0, 120) . '…' : $s;
    }

    private function commentDto(object $c, array $users, array $replies): array
    {
        $u = $users[mb_strtoupper($c->UserName)] ?? null;
        $replyTo = null;
        if ($c->ReplyToUserName !== null) { $ru = $users[mb_strtoupper($c->ReplyToUserName)] ?? null; $replyTo = $ru && trim($ru['name']) !== '' ? $ru['name'] : $c->ReplyToUserName; }
        $mine = strcasecmp($c->UserName, (string)$this->me()) === 0;
        return ['id' => (int)$c->Id, 'parentId' => $c->ParentId === null ? null : (int)$c->ParentId, 'userName' => $c->UserName,
            'fullName' => trim((string)($u['name'] ?? '')) === '' ? $c->UserName : $u['name'], 'avatarUrl' => $u['avatar'] ?? null,
            'text' => $c->Text, 'sticker' => $c->Sticker, 'replyToName' => $replyTo, 'createdAt' => self::iso($c->CreatedDate), 'edited' => $c->EditedDate !== null,
            'canEdit' => $mine && $c->Sticker === null, 'canDelete' => $mine || $this->isAdmin(), 'replies' => $replies,
            'likes' => (int)$c->LikeCount, 'liked' => isset($this->likedComments[$c->Id])];
    }

    public function comments(Request $r, $id)
    {
        $id = (int)$id;
        $take = max(1, min(100, (int)($r->query('take') ?? 30)));
        $total = DB::table('ReelComments')->where('ReelId', $id)->count();
        $q = DB::table('ReelComments')->where('ReelId', $id)->whereNull('ParentId');
        if ((int)$r->query('before') > 0) $q->where('Id', '<', (int)$r->query('before'));
        $rows = $q->orderByDesc('Id')->limit($take + 1)->get()->all();
        $hasMore = count($rows) > $take;
        if ($hasMore) array_pop($rows);
        $pids = array_map(fn ($c) => (int)$c->Id, $rows);
        $replies = $pids ? DB::table('ReelComments')->whereIn('ParentId', $pids)->orderBy('Id')->get()->all() : [];
        $all = array_merge($rows, $replies);
        $users = $this->users(array_merge(array_map(fn ($c) => $c->UserName, $all), array_map(fn ($c) => $c->ReplyToUserName ?? $c->UserName, $all)));
        $me = $this->me();
        $allIds = array_map(fn ($c) => (int)$c->Id, $all);
        $this->likedComments = $me && $allIds ? array_flip(DB::table('ReelCommentLikes')->whereIn('CommentId', $allIds)->where('UserName', $me)->pluck('CommentId')->all()) : [];
        $by = [];
        foreach ($replies as $x) $by[$x->ParentId][] = $x;
        $items = array_map(fn ($c) => $this->commentDto($c, $users, array_map(fn ($x) => $this->commentDto($x, $users, []), $by[$c->Id] ?? [])), $rows);
        return $this->json(['items' => $items, 'hasMore' => $hasMore, 'total' => $total]);
    }

    public function addComment(Request $r, $id)
    {
        $text = self::clean($r->input('text'), 1000);
        $sticker = trim((string)$r->input('sticker'));
        $sticker = $sticker === '' ? null : $sticker;
        if ($sticker !== null && !isset(self::STICKERS[$sticker])) return $this->fail(400, $this->t('Belə stiker yoxdur.'));
        if ($text === null && $sticker === null) return $this->fail(400, $this->t('Rəy boş ola bilməz.'));
        $reel = $this->reel($id);
        if (!$reel) return $this->notFound();
        $target = null;
        if ((int)$r->input('parentId') > 0) {
            $target = DB::table('ReelComments')->where('Id', (int)$r->input('parentId'))->where('ReelId', $reel->Id)->first();
            if (!$target) return $this->fail(404, $this->t('Rəy tapılmadı.'));
        }
        $cid = DB::table('ReelComments')->insertGetId(['ReelId' => $reel->Id, 'ParentId' => $target ? ($target->ParentId ?? $target->Id) : null,
            'ReplyToUserName' => $target?->UserName, 'UserName' => $this->me(), 'Text' => $text ?? '', 'Sticker' => $sticker, 'LikeCount' => 0, 'CreatedDate' => now_az()]);
        DB::table('Reels')->where('Id', $reel->Id)->update(['CommentCount' => DB::table('ReelComments')->where('ReelId', $reel->Id)->count()]);
        $c = DB::table('ReelComments')->where('Id', $cid)->first();
        $snippet = self::snippet($c);
        if ($target) $this->notify($target->UserName, 'comment_reply', (int)$reel->Id, $cid, $snippet);
        if (!$target || strcasecmp($target->UserName, $reel->AuthorUserName) !== 0) $this->notify($reel->AuthorUserName, 'reel_comment', (int)$reel->Id, $cid, $snippet);
        return $this->json($this->commentDto($c, $this->users([$c->UserName, $c->ReplyToUserName]), []));
    }

    public function editComment(Request $r, $commentId)
    {
        $c = DB::table('ReelComments')->where('Id', (int)$commentId)->first();
        if (!$c) return $this->fail(404, $this->t('Rəy tapılmadı.'));
        if (strcasecmp($c->UserName, (string)$this->me()) !== 0) return $this->fail(403, $this->t('Yalnız öz rəyinizi redaktə edə bilərsiniz.'));
        if ($c->Sticker !== null) return $this->fail(400, $this->t('Stikeri redaktə etmək olmur.'));
        $text = self::clean($r->input('text'), 1000);
        if ($text === null) return $this->fail(400, $this->t('Rəy boş ola bilməz.'));
        if ($text !== $c->Text) {
            DB::table('ReelComments')->where('Id', $c->Id)->update(['Text' => $text, 'EditedDate' => now_az()]);
            $c = DB::table('ReelComments')->where('Id', $c->Id)->first();
            DB::table('Notifications')->where('CommentId', $c->Id)->update(['Snippet' => self::snippet($c)]);
        }
        return $this->json($this->commentDto($c, $this->users([$c->UserName, $c->ReplyToUserName]), []));
    }

    public function deleteComment($commentId)
    {
        $c = DB::table('ReelComments')->where('Id', (int)$commentId)->first();
        if (!$c) return $this->fail(404, $this->t('Rəy tapılmadı.'));
        if (!$this->isAdmin() && strcasecmp($c->UserName, (string)$this->me()) !== 0) return $this->fail(403, $this->t('Bu rəyi silə bilməzsiniz.'));
        $ids = DB::table('ReelComments')->where('Id', $c->Id)->orWhere('ParentId', $c->Id)->pluck('Id')->all();
        DB::transaction(function () use ($ids, $c) {
            DB::table('Notifications')->whereIn('CommentId', $ids)->delete();
            DB::table('ReelCommentLikes')->whereIn('CommentId', $ids)->delete();
            DB::table('ReelComments')->whereIn('Id', $ids)->delete();
            DB::table('Reels')->where('Id', $c->ReelId)->update(['CommentCount' => DB::table('ReelComments')->where('ReelId', $c->ReelId)->count()]);
        });
        return $this->noContent();
    }

    public function likeComment(Request $r, $commentId)
    {
        $c = DB::table('ReelComments')->where('Id', (int)$commentId)->first();
        if (!$c) return $this->fail(404, $this->t('Rəy tapılmadı.'));
        $me = $this->me();
        $exists = DB::table('ReelCommentLikes')->where('CommentId', $c->Id)->where('UserName', $me)->exists();
        $want = $this->wanted($r, $exists, 'like');
        if ($want && !$exists) DB::table('ReelCommentLikes')->insertOrIgnore(['CommentId' => $c->Id, 'UserName' => $me, 'CreatedDate' => now_az()]);
        elseif (!$want && $exists) DB::table('ReelCommentLikes')->where('CommentId', $c->Id)->where('UserName', $me)->delete();
        $count = DB::table('ReelCommentLikes')->where('CommentId', $c->Id)->count();
        DB::table('ReelComments')->where('Id', $c->Id)->update(['LikeCount' => $count]);
        if ($want && !$exists) $this->notify($c->UserName, 'comment_like', (int)$c->ReelId, (int)$c->Id, self::snippet($c));
        elseif (!$want && $exists) DB::table('Notifications')->where('Type', 'comment_like')->where('CommentId', $c->Id)->where('ActorUserName', $me)->delete();
        return $this->json(['liked' => $want, 'likes' => $count]);
    }

    public function save(Request $r, $id)
    {
        if (!$this->reel($id)) return $this->notFound();
        $me = $this->me();
        $exists = DB::table('ReelSaves')->where('ReelId', (int)$id)->where('UserName', $me)->exists();
        $want = $this->wanted($r, $exists, 'save');
        if ($want && !$exists) DB::table('ReelSaves')->insertOrIgnore(['ReelId' => (int)$id, 'UserName' => $me, 'CreatedDate' => now_az()]);
        elseif (!$want && $exists) DB::table('ReelSaves')->where('ReelId', (int)$id)->where('UserName', $me)->delete();
        return $this->json(['saved' => $want]);
    }

    public function saved(Request $r)
    {
        $take = max(1, min(60, (int)($r->query('take') ?? 30)));
        $me = $this->me();
        $q = DB::table('ReelSaves as s')->join('Reels as r', 'r.Id', '=', 's.ReelId')->where('s.UserName', $me)->where('r.SoftDeleted', 0);
        if ((int)$r->query('before') > 0) {
            $pivot = DB::table('ReelSaves')->where('UserName', $me)->where('ReelId', (int)$r->query('before'))->value('Id');
            if ($pivot) $q->where('s.Id', '<', $pivot);
        }
        $rows = $q->orderByDesc('s.Id')->limit($take + 1)->get(['r.*'])->all();
        $hasMore = count($rows) > $take;
        if ($hasMore) array_pop($rows);
        return $this->json(['items' => $this->dtos($rows), 'hasMore' => $hasMore]);
    }

    public function tags(Request $r)
    {
        $take = max(1, min(50, (int)($r->query('take') ?? 20)));
        $q = DB::table('ReelTags as t')->join('Reels as r', 'r.Id', '=', 't.ReelId')->where('r.SoftDeleted', 0);
        if ($s = self::normalizeTag($r->query('q'))) $q->where('t.Tag', 'like', str_replace(['%', '_'], ['\%', '\_'], $s) . '%');
        $rows = $q->groupBy('t.Tag')->selectRaw('t.Tag as tag, COUNT(*) as cnt')->orderByDesc('cnt')->orderBy('t.Tag')->limit($take)->get();
        return $this->json($rows->map(fn ($x) => ['tag' => $x->tag, 'count' => (int)$x->cnt])->values());
    }
}
