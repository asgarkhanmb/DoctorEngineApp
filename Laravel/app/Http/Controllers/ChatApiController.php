<?php
namespace App\Http\Controllers;

use App\Services\ChatNotifier;
use App\Services\ChatService as C;
use App\Support\L;
use App\Support\Me;
use App\Support\WebPush;
use Illuminate\Http\Request;

/** /api/chat/* — port of ChatControllerBase + ChatApiController (cookie + antiforgery). */
class ChatApiController extends Controller
{
    private function me(): string { return Me::name() ?? ''; }
    private function admin(): bool { return Me::isAdmin(); }
    private function conv(?string $c): ?string { return C::resolve($this->me(), $this->admin(), $c); }
    private function noConv() { return $this->json(['error' => L::t('Yazışma tapılmadı.')], 404); }
    private function bad(?string $e) { return $this->json(['error' => $e], 400); }
    private function forbidAdmin() { return $this->json(['error' => L::t('İcazə yoxdur.')], 403); }

    /** Push notifications after the response is sent (like Task.Run). */
    private function queuePush(array $messages): void
    {
        if (!$messages || !WebPush::configured()) return;
        app()->terminating(function () use ($messages) {
            foreach ($messages as $m) { try { WebPush::notifyNewMessage($m); } catch (\Throwable $e) { report($e); } }
        });
    }

    public function messages(Request $r)
    {
        $c = $this->conv($r->query('conversation'));
        if ($c === null) return $this->noConv();
        $before = $r->query('beforeId');
        return $this->json(C::page($c, $this->me(), $this->admin(), is_numeric($before) ? (int)$before : null, (int)$r->query('take', 30)));
    }

    public function conversations() { return $this->json(C::conversations($this->me(), $this->admin())); }

    public function search(Request $r)
    {
        $c = $this->conv($r->query('conversation'));
        if ($c === null) return $this->noConv();
        return $this->json(C::search($c, $this->me(), $r->query('q')));
    }

    public function unread() { return $this->json(['count' => C::unreadCount($this->me(), $this->admin())]); }

    public function read(Request $r) { return $this->receipt($r, true); }
    public function delivered(Request $r) { return $this->receipt($r, false); }

    private function receipt(Request $r, bool $read)
    {
        $c = $this->conv($r->input('conversation'));
        if ($c === null) return $this->noConv();
        $rc = $read ? C::markRead($c, $this->me(), $this->admin(), (int)$r->input('lastId')) : C::markDelivered($c, $this->me(), $this->admin(), (int)$r->input('lastId'));
        if ($rc) ChatNotifier::receipt($rc);
        return response('', 200);
    }

    public function send(Request $r)
    {
        $c = $this->conv($r->input('Conversation', $r->input('conversation')));
        if ($c === null) return $this->noConv();
        $reply = $r->input('ReplyToId', $r->input('replyToId'));
        [$msg, $err] = C::send($r->input('Message', $r->input('message')), $r->file('File') ?? $r->file('file'),
            is_numeric($reply) ? (int)$reply : null, $c, $this->me(), $this->admin());
        if ($err) return $this->bad($err);
        ChatNotifier::messageCreated($msg);
        $this->queuePush([$msg]);
        return $this->json($msg);
    }

    public function edit(Request $r)
    {
        [$msg, $err, $nf] = C::edit((int)$r->input('Id', $r->input('id')), $r->input('Message', $r->input('message')),
            $this->bool($r->input('RemoveAttachment', $r->input('removeAttachment'))), $r->file('File') ?? $r->file('file'), $this->me());
        if ($nf) return $this->json(['error' => L::t('Mesaj tapılmadı.')], 404);
        if ($err) return $this->bad($err);
        ChatNotifier::messageChanged($msg);
        return $this->json($msg);
    }

    public function delete(int $id)
    {
        $c = C::delete($id, $this->me(), $this->admin());
        if ($c === null) return $this->json(['error' => L::t('Mesaj tapılmadı.')], 404);
        ChatNotifier::messageDeleted($c, $id);
        return response('', 200);
    }

    public function react(Request $r)
    {
        $msg = C::react((int)$r->input('id'), $r->input('emoji'), $this->me(), $this->admin());
        if (!$msg) return $this->json(['error' => L::t('Mesaj tapılmadı.')], 404);
        ChatNotifier::messageChanged($msg);
        return $this->json($msg);
    }

    public function clear(Request $r)
    {
        $c = $this->conv($r->input('conversation'));
        if ($c === null) return $this->noConv();
        $all = $this->bool($r->input('forEveryone'));
        if ($err = C::clear($c, $this->me(), $this->admin(), $all)) return $this->bad($err);
        ChatNotifier::cleared($c, $this->me(), $all);
        return response('', 200);
    }

    public function users(Request $r)
    {
        if (!$this->admin()) return $this->forbidAdmin();
        return $this->json(C::users_($r->query('q')));
    }

    public function people(Request $r) { return $this->json(C::people($this->me(), $r->query('q'))); }

    public function direct(Request $r)
    {
        [$c, $err] = C::startDirect($this->me(), $this->admin(), $r->input('userName'));
        return $c === null ? $this->bad($err) : $this->json(['conversation' => $c]);
    }

    public function group(int $id)
    {
        $g = C::group($id, $this->me(), $this->admin());
        return $g ? $this->json($g) : $this->noConv();
    }

    private function groupVm(Request $r): array
    {
        $members = $r->input('Members', $r->input('members', []));
        return ['name' => $r->input('Name', $r->input('name')), 'description' => $r->input('Description', $r->input('description')),
            'allUsers' => $this->bool($r->input('AllUsers', $r->input('allUsers'))), 'adminsOnly' => $this->bool($r->input('AdminsOnly', $r->input('adminsOnly'))),
            'members' => is_array($members) ? $members : [$members]];
    }

    public function createGroup(Request $r)
    {
        if (!$this->admin()) return $this->forbidAdmin();
        [$g, $err] = C::createGroup($this->groupVm($r), $this->me());
        if (!$g) return $this->bad($err);
        ChatNotifier::groupChanged($g['conversation']);
        return $this->json($g);
    }

    public function updateGroup(Request $r, int $id)
    {
        if (!$this->admin()) return $this->forbidAdmin();
        [$g, $err] = C::updateGroup($id, $this->groupVm($r));
        if (!$g) return $this->bad($err);
        ChatNotifier::groupChanged($g['conversation']);
        return $this->json($g);
    }

    public function removeMember(Request $r, int $id)
    {
        if (!$this->admin()) return $this->forbidAdmin();
        $user = (string)$r->input('userName');
        $g = C::removeMember($id, $user);
        if (!$g) return $this->noConv();
        ChatNotifier::groupRemoved($g['conversation'], ['isGroup' => true, 'everyone' => false, 'userNames' => [$user], 'private' => false]);
        ChatNotifier::groupChanged($g['conversation']);
        return $this->json($g);
    }

    public function deleteGroup(int $id)
    {
        if (!$this->admin()) return $this->forbidAdmin();
        $aud = C::deleteGroup($id);
        if (!$aud) return $this->noConv();
        ChatNotifier::groupRemoved('g:' . $id, $aud);
        return response('', 200);
    }

    public function profile()
    {
        $p = C::profile($this->me());
        return $p ? $this->json($p) : response('', 404);
    }

    public function saveProfile(Request $r)
    {
        [$p, $err] = C::updateProfile($this->me(), $r->input('FullName', $r->input('fullName')), $r->input('About', $r->input('about')));
        if (!$p) return $this->bad($err);
        Me::refresh();
        return $this->json($p);
    }

    public function uploadAvatar(Request $r)
    {
        $f = $r->file('file');
        if (!$f) return $this->bad(L::t('Şəkil seçin.'));
        [$p, $err] = C::setAvatar($this->me(), $f);
        if (!$p) return $this->bad($err);
        Me::refresh();
        return $this->json($p);
    }

    public function removeAvatar()
    {
        [$p, $err] = C::setAvatar($this->me(), null);
        if (!$p) return $this->bad($err);
        Me::refresh();
        return $this->json($p);
    }

    public function contact(Request $r)
    {
        $c = $this->conv($r->query('conversation'));
        if ($c === null) return $this->noConv();
        $x = C::contact($c, $this->me(), $this->admin());
        return $x ? $this->json($x) : $this->noConv();
    }

    public function media(Request $r)
    {
        $c = $this->conv($r->query('conversation'));
        if ($c === null) return $this->noConv();
        $before = $r->query('beforeId');
        return $this->json(C::media($c, $this->me(), (string)$r->query('kind', 'media'), is_numeric($before) ? (int)$before : null, (int)$r->query('take', 60)));
    }

    public function broadcast(Request $r)
    {
        if (!$this->admin()) return $this->forbidAdmin();
        [$msgs, $err] = C::broadcast($r->input('Message', $r->input('message')), $r->file('File') ?? $r->file('file'), $this->me());
        if ($err) return $this->bad($err);
        foreach ($msgs as $m) ChatNotifier::messageCreated($m);
        $this->queuePush($msgs);
        return $this->json(['count' => count($msgs)]);
    }

    public function pushSubscribe(Request $r)
    {
        if (!WebPush::configured()) return $this->bad(L::t('Bildirişlər serverdə qurulmayıb.'));
        $ep = (string)$r->input('endpoint');
        $p = (string)$r->input('p256dh');
        $a = (string)$r->input('auth');
        if (!WebPush::allowedEndpoint($ep) || $p === '' || strlen($p) > 200 || $a === '' || strlen($a) > 100)
            return $this->bad(L::t('Abunəlik məlumatı düzgün deyil.'));
        WebPush::subscribe($this->me(), $ep, $p, $a);
        return response('', 200);
    }

    public function pushUnsubscribe(Request $r)
    {
        if ($ep = (string)$r->input('endpoint')) WebPush::unsubscribe($this->me(), $ep);
        return response('', 200);
    }
}
