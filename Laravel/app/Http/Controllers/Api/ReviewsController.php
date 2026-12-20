<?php
namespace App\Http\Controllers\Api;

use App\Services\AppNotifier;
use App\Support\L;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewsController extends ApiBase
{
    public function list(Request $r)
    {
        $take = max(1, min(50, (int)($r->query('take') ?? 20)));
        $stats = DB::table('Reviews')->where('Status', 'Approved')->groupBy('Rating')->selectRaw('Rating, COUNT(*) as Cnt')->pluck('Cnt', 'Rating')->all();
        $q = DB::table('Reviews')->where('Status', 'Approved');
        if ((int)$r->query('before') > 0) $q->where('Id', '<', (int)$r->query('before'));
        $rows = $q->orderByDesc('Id')->limit($take + 1)->get()->all();
        $hasMore = count($rows) > $take;
        if ($hasMore) array_pop($rows);
        $count = array_sum($stats);
        $sum = 0; foreach ($stats as $rt => $c) $sum += $rt * $c;
        $avg = $count === 0 ? 0 : round($sum / $count, 1);
        return $this->json(['items' => $this->dtos($rows, true), 'hasMore' => $hasMore, 'average' => $avg, 'count' => $count,
            'distribution' => array_map(fn ($i) => (int)($stats[$i] ?? 0), range(1, 5))]);
    }

    public function mine() { return $this->json($this->dtos(DB::table('Reviews')->where('UserName', $this->me())->orderByDesc('Id')->limit(50)->get()->all())); }

    public function create(Request $r)
    {
        $me = $this->me();
        $rating = (int)$r->input('rating');
        if ($rating < 1 || $rating > 5) return $this->fail(400, $this->t('1-dən 5-ə qədər ulduz seçin.'));
        $text = trim((string)$r->input('text'));
        $text = $text === '' ? null : mb_substr($text, 0, 1000);
        $rid = $r->input('reservationId');
        $service = null;
        if ($rid !== null) {
            $rid = (int)$rid;
            $res = DB::table('Reservations as r')->leftJoin('Services as s', 's.Id', '=', 'r.ServiceId')->where('r.Id', $rid)->where('r.UserName', $me)->first(['r.*', 's.Name as ServiceName']);
            if (!$res) return $this->fail(404, $this->t('Rezervasiya tapılmadı.'));
            if ($res->Status === 'Rejected') return $this->fail(400, $this->t('Rədd edilmiş rezervasiyaya rəy yazmaq olmaz.'));
            if (DB::table('Reviews')->where('ReservationId', $rid)->exists()) return $this->fail(409, $this->t('Bu təmirə artıq rəy yazmısınız.'));
            $service = $res->ServiceName;
        } elseif (DB::table('Reviews')->where('UserName', $me)->whereNull('ReservationId')->where('Status', 'Pending')->exists())
            return $this->fail(409, $this->t('Əvvəlki rəyiniz hələ yoxlanılır.'));
        try {
            $id = DB::table('Reviews')->insertGetId(['UserName' => $me, 'ReservationId' => $rid, 'ServiceName' => $service, 'Rating' => $rating,
                'Text' => $text, 'Status' => 'Pending', 'CreatedDate' => now_az()]);
        } catch (\Illuminate\Database\QueryException) { return $this->fail(409, $this->t('Bu təmirə artıq rəy yazmısınız.')); }
        foreach ($this->admins() as $a)
            if (strcasecmp($a, $me) !== 0) AppNotifier::notify($a, 'review_new', $me, refId: $id, snippet: str_repeat('★', $rating) . ($text === null ? '' : ' ' . $text));
        return $this->json($this->dtos([DB::table('Reviews')->where('Id', $id)->first()])[0]);
    }

    public function adminList(Request $r)
    {
        $status = $r->query('status', 'Pending');
        $q = DB::table('Reviews');
        if ($status !== null && $status !== '') $q->where('Status', $status);
        return $this->json($this->dtos($q->orderByDesc('Id')->limit(200)->get()->all()));
    }

    public function approve(Request $r, $id)
    {
        $rv = DB::table('Reviews')->where('Id', (int)$id)->first();
        if (!$rv) return $this->fail(404, $this->t('Rəy tapılmadı.'));
        $reply = trim((string)$r->input('reply'));
        DB::table('Reviews')->where('Id', $rv->Id)->update(['Status' => 'Approved', 'AdminReply' => $reply === '' ? $rv->AdminReply : mb_substr($reply, 0, 500), 'ModeratedDate' => now_az()]);
        if ($rv->Status !== 'Approved') AppNotifier::notify($rv->UserName, 'review_approved', $this->me(), refId: (int)$rv->Id, snippet: str_repeat('★', (int)$rv->Rating));
        return $this->json($this->dtos([DB::table('Reviews')->where('Id', $rv->Id)->first()])[0]);
    }

    public function reject($id)
    {
        if (!DB::table('Reviews')->where('Id', (int)$id)->exists()) return $this->fail(404, $this->t('Rəy tapılmadı.'));
        DB::table('Reviews')->where('Id', (int)$id)->update(['Status' => 'Rejected', 'ModeratedDate' => now_az()]);
        return $this->json($this->dtos([DB::table('Reviews')->where('Id', (int)$id)->first()])[0]);
    }

    public function delete($id)
    {
        DB::table('Notifications')->where('RefId', (int)$id)->whereIn('Type', ['review_new', 'review_approved'])->delete();
        return DB::table('Reviews')->where('Id', (int)$id)->delete() ? $this->noContent() : $this->fail(404, $this->t('Rəy tapılmadı.'));
    }

    private function admins(): array
    {
        return DB::table('AspNetUsers as u')->join('AspNetUserRoles as ur', 'ur.UserId', '=', 'u.Id')->join('AspNetRoles as r', 'r.Id', '=', 'ur.RoleId')
            ->where('r.Name', 'Admin')->pluck('u.UserName')->all();
    }

    private function dtos(array $rows, bool $public = false): array
    {
        $names = array_values(array_unique(array_map(fn ($r) => mb_strtoupper($r->UserName), $rows)));
        $users = [];
        if ($names) foreach (DB::table('AspNetUsers')->whereIn('NormalizedUserName', $names)->get(['UserName', 'FullName', 'ProfileImage']) as $u) $users[mb_strtoupper($u->UserName)] = $u;
        return array_map(function ($r) use ($users, $public) {
            $u = $users[mb_strtoupper($r->UserName)] ?? null;
            return ['id' => (int)$r->Id, 'userName' => $public ? '' : $r->UserName, 'name' => trim((string)($u->FullName ?? '')) === '' ? $r->UserName : $u->FullName,
                'avatarUrl' => empty($u?->ProfileImage) ? null : '/uploads/avatars/' . $u->ProfileImage, 'rating' => (int)$r->Rating, 'text' => $r->Text,
                'serviceName' => $r->ServiceName === null ? null : L::t($r->ServiceName), 'createdAt' => self::iso($r->CreatedDate),
                'status' => $r->Status, 'adminReply' => $r->AdminReply];
        }, $rows);
    }
}
