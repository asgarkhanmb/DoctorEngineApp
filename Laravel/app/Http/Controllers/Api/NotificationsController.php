<?php
namespace App\Http\Controllers\Api;

use App\Services\AppNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationsController extends ApiBase
{
    public function list(Request $r)
    {
        $take = max(1, min(100, (int)($r->query('take') ?? 30)));
        $me = $this->me();
        $q = DB::table('Notifications')->where('UserName', $me);
        if ((int)$r->query('before') > 0) $q->where('Id', '<', (int)$r->query('before'));
        $rows = $q->orderByDesc('Id')->limit($take + 1)->get()->all();
        $hasMore = count($rows) > $take;
        if ($hasMore) array_pop($rows);
        $actors = array_values(array_unique(array_map(fn ($n) => mb_strtoupper($n->ActorUserName), $rows)));
        $users = [];
        if ($actors) foreach (DB::table('AspNetUsers')->whereIn('NormalizedUserName', $actors)->get(['UserName', 'FullName', 'ProfileImage']) as $u) $users[mb_strtoupper($u->UserName)] = $u;
        $unread = DB::table('Notifications')->where('UserName', $me)->where('IsRead', 0)->count();
        $items = array_map(function ($n) use ($users) {
            $u = $users[mb_strtoupper($n->ActorUserName)] ?? null;
            $system = $n->ActorUserName === AppNotifier::SYSTEM_ACTOR;
            return ['id' => (int)$n->Id, 'type' => $n->Type, 'actor' => $n->ActorUserName,
                'actorName' => $system ? 'DoctorEngine' : (trim((string)($u->FullName ?? '')) === '' ? $n->ActorUserName : $u->FullName),
                'actorAvatarUrl' => $system || empty($u?->ProfileImage) ? null : '/uploads/avatars/' . $u->ProfileImage,
                'reelId' => $n->ReelId === null ? null : (int)$n->ReelId, 'commentId' => $n->CommentId === null ? null : (int)$n->CommentId,
                'snippet' => $n->Snippet, 'isRead' => (bool)$n->IsRead, 'createdAt' => self::iso($n->CreatedDate),
                'refId' => $n->RefId === null ? null : (int)$n->RefId, 'refCode' => $n->RefCode];
        }, $rows);
        return $this->json(['items' => $items, 'hasMore' => $hasMore, 'unread' => $unread]);
    }

    public function unreadCount() { return $this->json(['count' => DB::table('Notifications')->where('UserName', $this->me())->where('IsRead', 0)->count()]); }

    public function read(Request $r, $id)
    {
        $read = $r->query('read') === null ? true : filter_var($r->query('read'), FILTER_VALIDATE_BOOLEAN);
        $n = DB::table('Notifications')->where('Id', (int)$id)->where('UserName', $this->me())->update(['IsRead' => $read ? 1 : 0]);
        // SQLite reports 0 changed rows when the value is the same; check existence like EF ExecuteUpdate (matched rows)
        if (!$n && !DB::table('Notifications')->where('Id', (int)$id)->where('UserName', $this->me())->exists()) return $this->fail(404, $this->t('Bildiriş tapılmadı.'));
        return $this->noContent();
    }

    public function readAll() { DB::table('Notifications')->where('UserName', $this->me())->where('IsRead', 0)->update(['IsRead' => 1]); return $this->noContent(); }

    public function delete($id)
    {
        $n = DB::table('Notifications')->where('Id', (int)$id)->where('UserName', $this->me())->delete();
        return $n ? $this->noContent() : $this->fail(404, $this->t('Bildiriş tapılmadı.'));
    }

    public function deleteAll() { DB::table('Notifications')->where('UserName', $this->me())->delete(); return $this->noContent(); }
}
