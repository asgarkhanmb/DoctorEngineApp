<?php
namespace App\Hubs;

use App\Services\ChatNotifier;
use App\Services\ChatService;
use App\Support\Hub;
use App\Support\HubException;
use App\Support\L;
use App\Support\Site;
use Illuminate\Support\Facades\DB;

/**
 * Video / audio calls (WebRTC signaling) — /callHub. Call state lives in HubCalls (JSON) instead of process memory.
 * Server → client: IncomingCall, CallAnswered, CallCancelled, CallDeclined, ParticipantJoined, ParticipantLeft, Signal, CallEnded
 */
class CallHub extends BaseHub
{
    public const NAME = 'callHub';
    public const MAX_PARTICIPANTS = 8;
    public const ADMINS = 'call-admins';
    public static function userGroup(string $u): string { return 'call-u-' . mb_strtolower($u); }

    public function methods(): array { return ['startCall', 'join', 'decline', 'signal', 'leave']; }
    public function requiresLogin(): bool { return true; }

    public function connected(object $conn): void
    {
        if ($conn->UserName === null) return;
        Hub::addToGroup($conn->Id, self::userGroup($conn->UserName));
        if ($this->isAdmin($conn)) Hub::addToGroup($conn->Id, self::ADMINS);
    }

    public function disconnected(object $conn): void
    {
        if ($conn->CallId) $this->leaveInternal($conn->CallId, $conn->Id);
    }

    // ---------- state ----------

    private static function load(string $id): ?array
    {
        $j = DB::table('HubCalls')->where('Id', $id)->value('Json');
        return $j ? json_decode($j, true) : null;
    }

    private static function save(array $c): void
    {
        DB::table('HubCalls')->updateOrInsert(['Id' => $c['id']], ['Json' => json_encode($c, JSON_UNESCAPED_UNICODE), 'Updated' => time()]);
    }

    private static function setConnCall(string $connId, ?string $callId): void
    {
        DB::table('HubConnections')->where('Id', $connId)->update(['CallId' => $callId]);
    }

    private static function send(string $target, string $method, array $args, ?string $except = null): void
    {
        Hub::send(self::NAME, $target === 'call-all' ? 'all' : (str_starts_with($target, 'c:') ? $target : 'g:' . $target), $method, $args, $except);
    }

    private static function displayName(string $user): string
    {
        $n = DB::table('AspNetUsers')->where('UserName', $user)->value('FullName');
        return trim((string)$n) === '' ? $user : $n;
    }

    // ---------- methods ----------

    public function startCall(object $conn, $conversation = null, $video = false)
    {
        $me = $conn->UserName;
        $admin = $this->isAdmin($conn);
        $video = (bool)$video;
        $key = ChatService::resolve($me, $admin, is_string($conversation) ? $conversation : null) ?? throw new HubException(L::t('Yazışma tapılmadı.'));
        $isDirect = ChatService::isDirectKey($key);
        $isGroup = ChatService::isGroupKey($key) && !$isDirect;
        $ring = [];
        $groupTitle = '';
        if ($isDirect) {
            foreach (ChatService::audience($key)['userNames'] as $u) if (strcasecmp($u, $me) !== 0) $ring[] = self::userGroup($u);
        } elseif ($isGroup) {
            $aud = ChatService::audience($key);
            if ($aud['everyone']) $ring[] = 'call-all';
            else foreach ($aud['userNames'] as $u) $ring[] = self::userGroup($u);
            $ring[] = self::ADMINS;
            $groupTitle = ChatService::group(ChatService::groupIdOf($key), $me, $admin)['name'] ?? '';
        } elseif ($admin) $ring[] = self::userGroup($key);
        else $ring[] = self::ADMINS;
        $ring = array_values(array_unique($ring));

        $myName = self::displayName($me);
        $call = ['id' => bin2hex(random_bytes(16)), 'conversation' => $key, 'isGroup' => $isGroup, 'video' => $video, 'caller' => $me,
            'callerIsAdmin' => $admin, 'groupTitle' => $groupTitle, 'started' => time(), 'answered' => null, 'ended' => false,
            'participants' => [$conn->Id => ['user' => $me, 'name' => $myName]], 'ring' => $ring];
        self::save($call);
        self::setConnCall($conn->Id, $call['id']);

        $payload = ['callId' => $call['id'], 'conversation' => $key, 'isGroup' => $isGroup, 'video' => $video, 'from' => $me,
            'fromName' => $myName, 'fromIsAdmin' => $admin, 'title' => $isGroup ? $groupTitle : $myName];
        if (in_array('call-all', $ring, true)) self::send('call-all', 'IncomingCall', [$payload], $conn->Id);
        else foreach ($ring as $g) self::send($g, 'IncomingCall', [$payload], $conn->Id);

        $title = $isGroup ? $groupTitle : ($admin ? self::displayName($key) : Site::name());
        return ['callId' => $call['id'], 'title' => $title, 'isGroup' => $isGroup, 'video' => $video];
    }

    public function join(object $conn, $callId = null)
    {
        $call = is_string($callId) ? self::load($callId) : null;
        if (!$call || $call['ended']) throw new HubException(L::t('Zəng artıq bitib.'));
        if (ChatService::resolve($conn->UserName, $this->isAdmin($conn), $call['conversation']) === null) throw new HubException(L::t('Yazışma tapılmadı.'));
        if (count($call['participants']) >= self::MAX_PARTICIPANTS) throw new HubException(L::t('Zəngdə yer yoxdur (maksimum {0} nəfər).', self::MAX_PARTICIPANTS));
        $existing = [];
        foreach ($call['participants'] as $cid => $p) $existing[] = ['connectionId' => $cid, 'userName' => $p['user'], 'name' => $p['name']];
        $myName = self::displayName($conn->UserName);
        $call['participants'][$conn->Id] = ['user' => $conn->UserName, 'name' => $myName];
        $first = $call['answered'] === null;
        if ($first) $call['answered'] = time();
        self::save($call);
        self::setConnCall($conn->Id, $call['id']);
        foreach ($existing as $p) self::send('c:' . $p['connectionId'], 'ParticipantJoined', [['connectionId' => $conn->Id, 'userName' => $conn->UserName, 'name' => $myName]]);
        if (!$call['isGroup'] && $first)
            foreach ($call['ring'] as $g) self::send($g, 'CallAnswered', [['callId' => $call['id'], 'by' => $conn->UserName]], $conn->Id);
        return ['callId' => $call['id'], 'conversation' => $call['conversation'], 'isGroup' => $call['isGroup'], 'video' => $call['video'],
            'title' => $call['isGroup'] ? $call['groupTitle'] : ($existing[0]['name'] ?? ''), 'participants' => $existing];
    }

    public function decline(object $conn, $callId = null)
    {
        $call = is_string($callId) ? self::load($callId) : null;
        if (!$call || $call['isGroup'] || $call['answered'] !== null) return null;
        if (!$call['callerIsAdmin'] && $this->isAdmin($conn)) return null;   // other technicians keep ringing
        foreach (array_keys($call['participants']) as $p) self::send('c:' . $p, 'CallDeclined', [['callId' => $call['id'], 'by' => $conn->UserName]]);
        self::end($call, true);
        return null;
    }

    public function signal(object $conn, $to = null, $payload = null)
    {
        if (!$conn->CallId || !is_string($to) || !is_array($payload)) return null;
        $call = self::load($conn->CallId);
        if (!$call || !isset($call['participants'][$to])) return null;
        if (strlen(json_encode($payload)) > 64000) return null;
        self::send('c:' . $to, 'Signal', [$conn->Id, $payload]);
        return null;
    }

    public function leave(object $conn, $callId = null)
    {
        if (is_string($callId)) $this->leaveInternal($callId, $conn->Id);
        return null;
    }

    private function leaveInternal(string $callId, string $connId): void
    {
        self::setConnCall($connId, null);
        $call = self::load($callId);
        if (!$call || !isset($call['participants'][$connId])) return;
        unset($call['participants'][$connId]);
        self::save($call);
        foreach (array_keys($call['participants']) as $p) self::send('c:' . $p, 'ParticipantLeft', [$connId]);
        if (count($call['participants']) <= 1) {
            foreach (array_keys($call['participants']) as $p) self::send('c:' . $p, 'CallEnded', [['callId' => $call['id']]]);
            self::end($call, $call['answered'] === null);
        }
    }

    private static function end(array $call, bool $missed): void
    {
        if ($call['ended']) return;
        DB::table('HubCalls')->where('Id', $call['id'])->delete();
        foreach (array_keys($call['participants']) as $p) self::setConnCall($p, null);
        foreach ($call['ring'] as $g) self::send($g, 'CallCancelled', [['callId' => $call['id']]]);
        try {
            $icon = $call['video'] ? '📹 ' : '📞 ';
            if ($missed || $call['answered'] === null) $text = $icon . L::t('Buraxılmış zəng');
            else {
                $d = time() - $call['answered'];
                $text = $icon . ($call['video'] ? L::t('Video zəng') : L::t('Səsli zəng')) . ' · ' . intdiv($d, 60) . ':' . sprintf('%02d', $d % 60);
            }
            [$msg] = ChatService::send($text, null, null, $call['conversation'], $call['caller'], $call['callerIsAdmin']);
            if ($msg) ChatNotifier::messageCreated($msg);
        } catch (\Throwable $e) { report($e); }
    }

    /** Calls nobody touched for an hour are dropped (WebCron). */
    public static function cleanup(): void
    {
        DB::table('HubCalls')->where('Updated', '<', time() - 3600)->delete();
    }
}
