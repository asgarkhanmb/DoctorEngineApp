<?php
namespace App\Services;

use App\Support\L;
use App\Support\Site;
use App\Support\Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Chat (WhatsApp-like) — port of ChatService.cs:
 *  - private conversation customer ↔ technicians: ChatMessages.ConversationUserName = customer name, ✓✓ in ChatConversations
 *  - group: ConversationUserName = "g:{id}", members and ✓✓ in ChatGroupMembers; direct chat between two users "d:{id}"
 *  - broadcast: the same message into every customer's private conversation
 * DTOs are plain arrays with the same camelCase keys the ASP.NET JSON had.
 */
class ChatService
{
    public const MAX_MESSAGE_LENGTH = 1000;
    public const MAX_IMAGE_BYTES = 10 * 1024 * 1024;
    public const MAX_VIDEO_BYTES = 100 * 1024 * 1024;
    public const MAX_AUDIO_BYTES = 16 * 1024 * 1024;
    public const MAX_AVATAR_BYTES = 5 * 1024 * 1024;
    public const ALLOWED_REACTIONS = ['👍', '❤️', '😂', '😮', '😢', '🙏', '👏', '🔥', '🎉', '😍', '🤔', '👌', '✅', '🔧', '🚗'];
    public const GROUP_PREFIX = 'g:';
    public const DIRECT_PREFIX = 'd:';
    private const ONLINE_WINDOW = 90;
    private const REPLY_SNIPPET = 160;

    public static function isGroupKey(?string $c): bool { return $c !== null && (str_starts_with($c, self::GROUP_PREFIX) || str_starts_with($c, self::DIRECT_PREFIX)); }
    public static function isDirectKey(?string $c): bool { return $c !== null && str_starts_with($c, self::DIRECT_PREFIX); }
    public static function groupIdOf(?string $c): ?int
    {
        return self::isGroupKey($c) && preg_match('/^\d+$/', substr($c, 2)) ? (int)substr($c, 2) : null;
    }
    private static function key(object $g): string { return ($g->IsDirect ? self::DIRECT_PREFIX : self::GROUP_PREFIX) . $g->Id; }

    private static function now(): string { return now_az(); }
    private static function iso(?string $d): ?string { return $d ? str_replace(' ', 'T', substr($d, 0, 19)) : null; }
    private static function avatarUrl(?string $img): ?string { return $img ? '/uploads/avatars/' . $img : null; }
    private static function normalize(?string $t): ?string
    {
        if ($t === null || trim($t) === '') return null;
        return trim(str_replace("\r\n", "\n", $t));
    }
    private static function isOnline($flag, ?string $lastSeen): bool
    {
        return $flag && $lastSeen && (time() - strtotime($lastSeen . ' Asia/Baku')) < self::ONLINE_WINDOW;
    }
    private static function siteTitle(): string
    {
        $s = Site::settings();
        return trim((string)($s->SiteName ?? '')) === '' ? Site::DEFAULT_NAME : $s->SiteName;
    }
    private static function siteLogo(): ?string
    {
        $s = Site::settings();
        return empty($s->LogoImage) ? null : '/uploads/site/' . $s->LogoImage;
    }
    private static function users() { return DB::table('AspNetUsers'); }
    private static function msgs() { return DB::table('ChatMessages')->where('SoftDeleted', 0); }

    // ================= CONVERSATION / ACCESS =================

    public static function resolve(string $username, bool $isAdmin, ?string $conversation): ?string
    {
        if (($gid = self::groupIdOf($conversation)) !== null) {
            $g = DB::table('ChatGroups')->where('Id', $gid)->first(['Id', 'IsDirect']);
            if (!$g || self::isDirectKey($conversation) !== (bool)$g->IsDirect) return null;
            return self::canAccessGroup($gid, $username, $isAdmin) ? self::key($g) : null;
        }
        if (!$isAdmin) {
            // a customer only sees their own private conversation
            return ($conversation === null || trim($conversation) === '' || strcasecmp($conversation, $username) === 0) ? $username : null;
        }
        if ($conversation === null || trim($conversation) === '') return null;
        return self::users()->where('NormalizedUserName', mb_strtoupper(trim($conversation)))->value('UserName');
    }

    private static function isMember(int $gid, string $user): bool
    {
        return DB::table('ChatGroupMembers')->where('GroupId', $gid)->where('UserName', $user)->where('IsExplicit', 1)->exists();
    }

    private static function canAccessGroup(int $gid, string $username, bool $isAdmin): bool
    {
        $g = DB::table('ChatGroups')->where('Id', $gid)->first(['AllUsers', 'IsDirect']);
        if (!$g) return false;
        if ($g->IsDirect) return self::isMember($gid, $username);
        if ($isAdmin || $g->AllUsers) return true;
        return self::isMember($gid, $username);
    }

    /** @return array{isGroup:bool,everyone:bool,userNames:string[],private:bool} */
    public static function audience(string $conversation): array
    {
        $gid = self::groupIdOf($conversation);
        if ($gid === null) return ['isGroup' => false, 'everyone' => false, 'userNames' => [$conversation], 'private' => false];
        $g = DB::table('ChatGroups')->where('Id', $gid)->first();
        if (!$g) return ['isGroup' => true, 'everyone' => false, 'userNames' => [], 'private' => false];
        if ($g->AllUsers) return ['isGroup' => true, 'everyone' => true, 'userNames' => [], 'private' => false];
        $members = DB::table('ChatGroupMembers')->where('GroupId', $gid)->where('IsExplicit', 1)->pluck('UserName')->all();
        return ['isGroup' => true, 'everyone' => false, 'userNames' => $members, 'private' => (bool)$g->IsDirect];
    }

    // ================= READ =================

    public static function page(string $conversation, string $viewer, bool $viewerIsAdmin, ?int $beforeId, int $take): array
    {
        $take = max(1, min(100, $take));
        $cleared = self::clearedId($viewer, $conversation);
        $q = self::msgs()->where('ConversationUserName', $conversation)->where('Id', '>', $cleared);
        if ($beforeId) $q->where('Id', '<', $beforeId);
        $items = $q->orderByDesc('Id')->limit($take + 1)->get()->all();
        $hasMore = count($items) > $take;
        $page = array_reverse(array_slice($items, 0, $take));
        $gid = self::groupIdOf($conversation);
        return [
            'messages' => self::map($page),
            'hasMore' => $hasMore,
            'peer' => $gid !== null ? self::groupPeer($gid, $viewer, $viewerIsAdmin) : self::peer($conversation, $viewerIsAdmin),
        ];
    }

    public static function search(string $conversation, string $viewer, ?string $query): array
    {
        $cleared = self::clearedId($viewer, $conversation);
        $query = trim((string)$query);
        if (mb_strlen($query) < 2) return [];
        $query = mb_substr($query, 0, 100);
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
        $items = self::msgs()->where('ConversationUserName', $conversation)->where('Id', '>', $cleared)
            ->whereNotNull('Message')->whereRaw('"Message" LIKE ? ESCAPE \'\\\'', [$like])
            ->orderByDesc('Id')->limit(50)->get()->all();
        return self::map($items);
    }

    // ================= CONVERSATION LIST =================

    public static function conversations(string $viewer, bool $isAdmin): array
    {
        $rows = [];
        $clears = DB::table('ChatClears')->where('UserName', $viewer)->pluck('ClearedId', 'Conversation')->all();
        if ($isAdmin) {
            $convs = DB::table('ChatConversations')->orderByDesc('LastMessageId')->limit(300)->get()->all();
            $rows = self::conversationRows($convs);
        } else {
            $rows[] = self::supportRow($viewer);
        }
        $rows = array_merge($rows, self::groupRows($viewer, $isAdmin));

        $result = [];
        foreach ($rows as $r) {
            $cl = (int)($clears[$r['conversation']] ?? 0);
            if ($cl <= 0) { $result[] = $r; continue; }
            if ($r['isSupport']) {
                if ($r['lastMessageId'] <= $cl || $r['lastMessageId'] === PHP_INT_MAX) {
                    $r['lastMessage'] = L::t('Ustalarla yazışın');
                    $r['lastDate'] = '';
                    $r['lastDelivered'] = $r['lastRead'] = false;
                    $r['lastFromAdmin'] = true;
                    $r['unread'] = 0;
                }
                $result[] = $r;
                continue;
            }
            if ($r['lastMessageId'] <= $cl) continue;
            if ($r['unread'] > 0) $r['unread'] = self::countUnreadAfter($r['conversation'], $viewer, $isAdmin, $cl);
            $result[] = $r;
        }
        usort($result, fn ($a, $b) => $b['lastMessageId'] <=> $a['lastMessageId']);
        // JSON numbers: the "no message yet" support row stays first (C# used int.MaxValue)
        foreach ($result as &$r) if ($r['lastMessageId'] === PHP_INT_MAX) $r['lastMessageId'] = 2147483647;
        return $result;
    }

    public static function conversationRow(string $conversation): ?array
    {
        if (self::isGroupKey($conversation)) return null;
        $c = DB::table('ChatConversations')->where('UserName', $conversation)->first();
        return $c ? (self::conversationRows([$c])[0] ?? null) : null;
    }

    private static function convRow(array $o): array
    {
        return $o + ['conversation' => '', 'title' => '', 'avatarUrl' => null, 'online' => false, 'lastSeen' => null, 'lastMessageId' => 0,
            'lastMessage' => null, 'lastFromAdmin' => false, 'lastDate' => '', 'unread' => 0, 'lastDelivered' => false, 'lastRead' => false,
            'isGroup' => false, 'isDirect' => false, 'peerUserName' => null, 'lastSender' => null, 'isSupport' => false];
    }

    private static function supportRow(string $viewer): array
    {
        $conv = DB::table('ChatConversations')->where('UserName', $viewer)->first();
        [$online, $lastSeen] = self::supportPresence();
        $last = $conv ? DB::table('ChatMessages')->where('Id', $conv->LastMessageId)->first() : null;
        $unread = $conv ? self::msgs()->where('ConversationUserName', $viewer)->where('SenderIsAdmin', 1)->where('Id', '>', $conv->UserReadId)->count() : 0;
        return self::convRow([
            'conversation' => $viewer, 'isSupport' => true, 'title' => self::siteTitle(), 'avatarUrl' => self::siteLogo(),
            'online' => $online, 'lastSeen' => $lastSeen,
            'lastMessageId' => $conv ? (int)$conv->LastMessageId : PHP_INT_MAX,
            'lastMessage' => $last ? self::preview($last) : L::t('Ustalarla yazışın'),
            'lastFromAdmin' => $last ? (bool)$last->SenderIsAdmin : false,
            'lastDate' => self::iso($last->CreatedDate ?? null) ?? '',
            'unread' => $unread,
            'lastDelivered' => $last && !$last->SenderIsAdmin && $conv->AdminDeliveredId >= $last->Id,
            'lastRead' => $last && !$last->SenderIsAdmin && $conv->AdminReadId >= $last->Id,
        ]);
    }

    private static function userMap(array $names)
    {
        if (!$names) return [];
        $out = [];
        foreach (self::users()->whereIn('UserName', array_values(array_unique($names)))->get(['UserName', 'FullName', 'ProfileImage', 'ChatOnline', 'ChatLastSeen', 'ChatAbout', 'Email', 'PhoneNumber']) as $u)
            $out[mb_strtolower($u->UserName)] = $u;
        return $out;
    }

    private static function conversationRows(array $convs): array
    {
        if (!$convs) return [];
        $names = array_map(fn ($c) => $c->UserName, $convs);
        $users = self::userMap($names);
        $last = DB::table('ChatMessages')->whereIn('Id', array_map(fn ($c) => $c->LastMessageId, $convs))->get()->keyBy('Id');
        $unread = DB::table('ChatMessages as m')->join('ChatConversations as c', 'm.ConversationUserName', '=', 'c.UserName')
            ->where('m.SoftDeleted', 0)->where('m.SenderIsAdmin', 0)->whereColumn('m.Id', '>', 'c.AdminReadId')->whereIn('c.UserName', $names)
            ->groupBy('c.UserName')->select('c.UserName', DB::raw('count(*) as n'))->pluck('n', 'UserName')->all();
        $rows = [];
        foreach ($convs as $c) {
            $u = $users[mb_strtolower($c->UserName)] ?? null;
            $m = $last[$c->LastMessageId] ?? null;
            $online = $u && self::isOnline($u->ChatOnline, $u->ChatLastSeen);
            $rows[] = self::convRow([
                'conversation' => $c->UserName,
                'title' => trim((string)($u->FullName ?? '')) === '' ? $c->UserName : $u->FullName,
                'avatarUrl' => self::avatarUrl($u->ProfileImage ?? null),
                'online' => $online, 'lastSeen' => $online ? null : self::iso($u->ChatLastSeen ?? null),
                'lastMessageId' => (int)$c->LastMessageId,
                'lastMessage' => $m ? self::preview($m) : null,
                'lastFromAdmin' => $m ? (bool)$m->SenderIsAdmin : false,
                'lastDate' => self::iso($m->CreatedDate ?? $c->LastMessageDate) ?? '',
                'unread' => (int)($unread[$c->UserName] ?? 0),
                'lastDelivered' => $m && $m->SenderIsAdmin && $c->UserDeliveredId >= $m->Id,
                'lastRead' => $m && $m->SenderIsAdmin && $c->UserReadId >= $m->Id,
            ]);
        }
        return $rows;
    }

    private static function accessibleGroups(string $viewer, bool $isAdmin)
    {
        $member = fn ($q) => $q->select(DB::raw(1))->from('ChatGroupMembers as gm')->whereColumn('gm.GroupId', 'ChatGroups.Id')
            ->where('gm.UserName', $viewer)->where('gm.IsExplicit', 1);
        return $isAdmin
            ? DB::table('ChatGroups')->where(fn ($q) => $q->where('IsDirect', 0)->orWhereExists($member))
            : DB::table('ChatGroups')->where(fn ($q) => $q->where(fn ($w) => $w->where('AllUsers', 1)->where('IsDirect', 0))->orWhereExists($member));
    }

    private static function groupRows(string $viewer, bool $isAdmin): array
    {
        $groups = self::accessibleGroups($viewer, $isAdmin)->where(fn ($q) => $q->where('IsDirect', 0)->orWhere('LastMessageId', '>', 0))->get()->all();
        if (!$groups) return [];
        $peers = self::directPeers(array_map(fn ($g) => $g->Id, array_filter($groups, fn ($g) => $g->IsDirect)), $viewer);
        $ids = array_map(fn ($g) => $g->Id, $groups);
        $last = DB::table('ChatMessages')->whereIn('Id', array_map(fn ($g) => $g->LastMessageId, $groups))->get()->keyBy('Id');
        $mine = DB::table('ChatGroupMembers')->whereIn('GroupId', $ids)->where('UserName', $viewer)->get()->keyBy('GroupId');
        $ptrs = self::minPointers($ids);
        $rows = [];
        foreach ($groups as $g) {
            $key = self::key($g);
            $m = $last[$g->LastMessageId] ?? null;
            $readId = isset($mine[$g->Id]) ? (int)$mine[$g->Id]->ReadId : 0;
            $unread = self::msgs()->where('ConversationUserName', $key)->where('Id', '>', $readId)->where('UserName', '!=', $viewer)->count();
            $mineLast = $m && $m->UserName === $viewer;
            $p = $ptrs[$g->Id] ?? [0, 0];
            if ($g->IsDirect) {
                $o = $peers[$g->Id] ?? null;
                $rows[] = self::convRow([
                    'conversation' => $key, 'isDirect' => true, 'peerUserName' => $o['userName'] ?? null,
                    'title' => $o['title'] ?? L::t('İstifadəçi'), 'avatarUrl' => $o['avatarUrl'] ?? null,
                    'online' => $o['online'] ?? false, 'lastSeen' => $o['lastSeen'] ?? null,
                    'lastMessageId' => (int)$g->LastMessageId, 'lastMessage' => $m ? self::preview($m) : '',
                    'lastFromAdmin' => $mineLast, 'lastDate' => self::iso($m->CreatedDate ?? $g->LastMessageDate) ?? '',
                    'unread' => $unread, 'lastDelivered' => $mineLast && $p[1] >= $m->Id, 'lastRead' => $mineLast && $p[0] >= $m->Id,
                ]);
                continue;
            }
            $rows[] = self::convRow([
                'conversation' => $key, 'isGroup' => true, 'title' => $g->Name,
                'lastMessageId' => max((int)$g->LastMessageId, 0),
                'lastMessage' => $m ? self::preview($m) : ($g->Description ?? L::t('Qrup yaradıldı')),
                'lastSender' => $m ? ($mineLast ? L::t('Siz') : self::senderDisplay($m, $isAdmin)) : null,
                'lastFromAdmin' => $mineLast, 'lastDate' => self::iso($m->CreatedDate ?? $g->CreatedDate) ?? '',
                'unread' => $unread, 'lastDelivered' => $mineLast && $p[1] >= $m->Id, 'lastRead' => $mineLast && $p[0] >= $m->Id,
            ]);
        }
        return $rows;
    }

    /** groupId → the other member of a direct chat. */
    private static function directPeers(array $groupIds, string $viewer): array
    {
        if (!$groupIds) return [];
        $others = DB::table('ChatGroupMembers')->whereIn('GroupId', array_values($groupIds))->where('UserName', '!=', $viewer)
            ->where('IsExplicit', 1)->orderBy('Id')->get(['GroupId', 'UserName'])->all();
        $users = self::userMap(array_map(fn ($o) => $o->UserName, $others));
        $out = [];
        foreach ($others as $o) {
            if (isset($out[$o->GroupId])) continue;
            $u = $users[mb_strtolower($o->UserName)] ?? null;
            $online = $u && self::isOnline($u->ChatOnline, $u->ChatLastSeen);
            $out[$o->GroupId] = ['userName' => $o->UserName, 'title' => trim((string)($u->FullName ?? '')) === '' ? $o->UserName : $u->FullName,
                'avatarUrl' => self::avatarUrl($u->ProfileImage ?? null), 'online' => $online, 'lastSeen' => $online ? null : self::iso($u->ChatLastSeen ?? null)];
        }
        return $out;
    }

    /** groupId → [minRead, minDelivered] ("everyone has read"); a single member → 0. */
    private static function minPointers(array $groupIds): array
    {
        if (!$groupIds) return [];
        $out = [];
        foreach (DB::table('ChatGroupMembers')->whereIn('GroupId', array_values($groupIds))->groupBy('GroupId')
                     ->select('GroupId', DB::raw('min("ReadId") as r'), DB::raw('min("DeliveredId") as d'), DB::raw('count(*) as n'))->get() as $x)
            $out[$x->GroupId] = $x->n < 2 ? [0, 0] : [(int)$x->r, (int)$x->d];
        return $out;
    }

    private static function senderDisplay(object $m, bool $viewerIsAdmin): string
    {
        return $m->SenderIsAdmin && !$viewerIsAdmin ? L::t('Usta') . ' ' . $m->UserName : $m->UserName;
    }

    private static function peerDto(array $o): array
    {
        return $o + ['conversation' => '', 'title' => '', 'avatarUrl' => null, 'online' => false, 'lastSeen' => null, 'readUpToId' => 0,
            'deliveredUpToId' => 0, 'isGroup' => false, 'isDirect' => false, 'peerUserName' => null, 'memberCount' => 0,
            'canWrite' => true, 'adminsOnly' => false, 'allUsers' => false];
    }

    private static function peer(string $conversation, bool $viewerIsAdmin): array
    {
        $conv = DB::table('ChatConversations')->where('UserName', $conversation)->first();
        if ($viewerIsAdmin) {
            $u = self::users()->where('UserName', $conversation)->first();
            $online = $u && self::isOnline($u->ChatOnline, $u->ChatLastSeen);
            return self::peerDto([
                'conversation' => $conversation, 'title' => trim((string)($u->FullName ?? '')) === '' ? $conversation : $u->FullName,
                'avatarUrl' => self::avatarUrl($u->ProfileImage ?? null), 'online' => $online,
                'lastSeen' => $online ? null : self::iso($u->ChatLastSeen ?? null),
                'readUpToId' => (int)($conv->UserReadId ?? 0), 'deliveredUpToId' => (int)($conv->UserDeliveredId ?? 0),
            ]);
        }
        [$any, $lastSeen] = self::supportPresence();
        return self::peerDto([
            'conversation' => $conversation, 'title' => self::siteTitle(), 'avatarUrl' => self::siteLogo(), 'online' => $any, 'lastSeen' => $lastSeen,
            'readUpToId' => (int)($conv->AdminReadId ?? 0), 'deliveredUpToId' => (int)($conv->AdminDeliveredId ?? 0),
        ]);
    }

    private static function groupPeer(int $gid, string $viewer, bool $viewerIsAdmin): array
    {
        $g = DB::table('ChatGroups')->where('Id', $gid)->first();
        $p = self::minPointers([$gid])[$gid] ?? [0, 0];
        if ($g->IsDirect) {
            $o = self::directPeers([$gid], $viewer)[$gid] ?? null;
            return self::peerDto([
                'conversation' => self::key($g), 'isDirect' => true, 'peerUserName' => $o['userName'] ?? null,
                'title' => $o['title'] ?? L::t('İstifadəçi'), 'avatarUrl' => $o['avatarUrl'] ?? null,
                'online' => $o['online'] ?? false, 'lastSeen' => $o['lastSeen'] ?? null, 'canWrite' => $o !== null,
                'readUpToId' => $p[0], 'deliveredUpToId' => $p[1],
            ]);
        }
        $members = $g->AllUsers ? self::users()->where('EmailConfirmed', 1)->count()
            : DB::table('ChatGroupMembers')->where('GroupId', $gid)->where('IsExplicit', 1)->count();
        return self::peerDto([
            'conversation' => self::key($g), 'title' => $g->Name, 'isGroup' => true, 'memberCount' => $members,
            'adminsOnly' => (bool)$g->AdminsOnly, 'allUsers' => (bool)$g->AllUsers, 'canWrite' => $viewerIsAdmin || !$g->AdminsOnly,
            'readUpToId' => $p[0], 'deliveredUpToId' => $p[1],
        ]);
    }

    private static function adminQuery()
    {
        return DB::table('AspNetUsers as u')->join('AspNetUserRoles as ur', 'u.Id', '=', 'ur.UserId')
            ->join('AspNetRoles as r', 'ur.RoleId', '=', 'r.Id')->where('r.Name', 'Admin');
    }

    /** @return array<string,true> lower-case admin names */
    public static function adminNames(): array
    {
        $out = [];
        foreach (self::adminQuery()->pluck('u.UserName') as $n) $out[mb_strtolower($n)] = true;
        return $out;
    }

    // ================= SEND =================

    /** @return array{0:?array,1:?string} [message, error] */
    public static function send(?string $message, ?UploadedFile $file, ?int $replyToId, string $conversation, string $username, bool $isAdmin): array
    {
        $text = self::normalize($message);
        if ($text === null && !$file) return [null, L::t('Mesaj və ya fayl əlavə edin.')];
        if ($text !== null && mb_strlen($text) > self::MAX_MESSAGE_LENGTH) return [null, L::t('Mesaj maksimum {0} simvol ola bilər.', self::MAX_MESSAGE_LENGTH)];

        $group = null;
        if (($gid = self::groupIdOf($conversation)) !== null) {
            $group = DB::table('ChatGroups')->where('Id', $gid)->first();
            if (!$group) return [null, L::t('Yazışma tapılmadı.')];
            if ($group->AdminsOnly && !$isAdmin) return [null, L::t('Bu qrupda yalnız ustalar yaza bilər.')];
        }
        $replyTo = null;
        if ($replyToId > 0 && self::msgs()->where('Id', $replyToId)->where('ConversationUserName', $conversation)->exists()) $replyTo = $replyToId;

        $url = $type = null;
        if ($file) {
            [$url, $type, $err] = self::saveFile($file);
            if ($err) return [null, $err];
        }
        $now = self::now();
        try {
            $id = DB::transaction(function () use ($text, $username, $conversation, $isAdmin, $replyTo, $url, $type, $now, $group) {
                $id = DB::table('ChatMessages')->insertGetId([
                    'Message' => $text, 'UserName' => $username, 'ConversationUserName' => $conversation, 'SenderIsAdmin' => $isAdmin ? 1 : 0,
                    'ReplyToId' => $replyTo, 'AttachmentUrl' => $url, 'AttachmentType' => $type, 'CreatedDate' => $now, 'IsEdited' => 0, 'SoftDeleted' => 0,
                ]);
                if ($group) {
                    DB::table('ChatGroups')->where('Id', $group->Id)->update(['LastMessageId' => $id, 'LastMessageDate' => $now]);
                    $me = self::member($group->Id, $username, false);
                    DB::table('ChatGroupMembers')->where('Id', $me->Id)->update(['ReadId' => max($me->ReadId, $id), 'DeliveredId' => max($me->DeliveredId, $id)]);
                } else {
                    // the sender's side counts its own message as read
                    $c = self::conversationRowFor($conversation);
                    $upd = ['LastMessageId' => $id, 'LastMessageDate' => $now];
                    if ($isAdmin) $upd += ['AdminReadId' => max($c->AdminReadId, $id), 'AdminDeliveredId' => max($c->AdminDeliveredId, $id)];
                    else $upd += ['UserReadId' => max($c->UserReadId, $id), 'UserDeliveredId' => max($c->UserDeliveredId, $id)];
                    DB::table('ChatConversations')->where('Id', $c->Id)->update($upd);
                }
                return $id;
            });
        } catch (\Throwable $e) {
            self::deleteFile($url);
            throw $e;
        }
        return [self::map([DB::table('ChatMessages')->where('Id', $id)->first()])[0], null];
    }

    private static function conversationRowFor(string $conversation): object
    {
        $c = DB::table('ChatConversations')->where('UserName', $conversation)->first();
        if ($c) return $c;
        DB::table('ChatConversations')->insertOrIgnore(['UserName' => $conversation, 'LastMessageId' => 0, 'LastMessageDate' => self::now(),
            'UserDeliveredId' => 0, 'UserReadId' => 0, 'AdminDeliveredId' => 0, 'AdminReadId' => 0]);
        return DB::table('ChatConversations')->where('UserName', $conversation)->first();
    }

    /** Member row (for ✓✓); in an "all users" group created on first open. */
    private static function member(int $gid, string $userName, bool $explicit): object
    {
        $m = DB::table('ChatGroupMembers')->where('GroupId', $gid)->where('UserName', $userName)->first();
        if ($m) {
            if ($explicit && !$m->IsExplicit) {
                DB::table('ChatGroupMembers')->where('Id', $m->Id)->update(['IsExplicit' => 1]);
                $m->IsExplicit = 1;
            }
            return $m;
        }
        DB::table('ChatGroupMembers')->insertOrIgnore(['GroupId' => $gid, 'UserName' => $userName, 'IsExplicit' => $explicit ? 1 : 0,
            'ReadId' => 0, 'DeliveredId' => 0, 'JoinedDate' => self::now()]);
        $m = DB::table('ChatGroupMembers')->where('GroupId', $gid)->where('UserName', $userName)->first();
        $m->isNew = true;
        return $m;
    }

    // ================= EDIT / DELETE / REACT =================

    /** @return array{0:?array,1:?string,2:bool} [message, error, notFound] */
    public static function edit(int $id, ?string $message, bool $removeAttachment, ?UploadedFile $file, string $username): array
    {
        $msg = self::msgs()->where('Id', $id)->first();
        if (!$msg || $msg->UserName !== $username) return [null, null, true];
        $text = self::normalize($message);
        if ($text !== null && mb_strlen($text) > self::MAX_MESSAGE_LENGTH) return [null, L::t('Mesaj maksimum {0} simvol ola bilər.', self::MAX_MESSAGE_LENGTH), false];
        $keeps = $msg->AttachmentUrl !== null && !$removeAttachment && !$file;
        if ($text === null && !$file && !$keeps) return [null, L::t('Mesaj boş qala bilməz. Mətn yazın və ya fayl əlavə edin.'), false];

        $upd = ['Message' => $text, 'IsEdited' => 1, 'EditedDate' => self::now()];
        $old = null;
        if ($file) {
            [$url, $type, $err] = self::saveFile($file);
            if ($err) return [null, $err, false];
            $old = $msg->AttachmentUrl;
            $upd += ['AttachmentUrl' => $url, 'AttachmentType' => $type];
        } elseif ($removeAttachment && $msg->AttachmentUrl !== null) {
            $old = $msg->AttachmentUrl;
            $upd += ['AttachmentUrl' => null, 'AttachmentType' => null];
        }
        DB::table('ChatMessages')->where('Id', $id)->update($upd);
        self::deleteFileIfUnused($old);
        return [self::map([DB::table('ChatMessages')->where('Id', $id)->first()])[0], null, false];
    }

    /** Owner or a technician may delete. Returns the conversation key or null. */
    public static function delete(int $id, string $username, bool $isAdmin): ?string
    {
        $msg = self::msgs()->where('Id', $id)->first();
        if (!$msg || ($msg->UserName !== $username && !$isAdmin)) return null;
        if ($msg->UserName !== $username && self::isDirectKey($msg->ConversationUserName) && self::resolve($username, $isAdmin, $msg->ConversationUserName) === null) return null;
        $conversation = $msg->ConversationUserName ?? '';
        DB::transaction(function () use ($id, $conversation) {
            DB::table('ChatMessages')->where('Id', $id)->delete();
            DB::table('ChatReactions')->where('MessageId', $id)->delete();
            $prev = self::msgs()->where('ConversationUserName', $conversation)->orderByDesc('Id')->first(['Id', 'CreatedDate']);
            if (($gid = self::groupIdOf($conversation)) !== null) {
                $g = DB::table('ChatGroups')->where('Id', $gid)->first();
                if ($g && $g->LastMessageId == $id)
                    DB::table('ChatGroups')->where('Id', $gid)->update(['LastMessageId' => $prev->Id ?? 0, 'LastMessageDate' => $prev->CreatedDate ?? $g->CreatedDate]);
            } else {
                $c = DB::table('ChatConversations')->where('UserName', $conversation)->first();
                if ($c && $c->LastMessageId == $id) {
                    if (!$prev) DB::table('ChatConversations')->where('Id', $c->Id)->delete();
                    else DB::table('ChatConversations')->where('Id', $c->Id)->update(['LastMessageId' => $prev->Id, 'LastMessageDate' => $prev->CreatedDate]);
                }
            }
        });
        self::deleteFileIfUnused($msg->AttachmentUrl);
        return $conversation;
    }

    public static function react(int $id, ?string $emoji, string $username, bool $isAdmin): ?array
    {
        $msg = self::msgs()->where('Id', $id)->first();
        if (!$msg || self::resolve($username, $isAdmin, $msg->ConversationUserName) === null) return null;
        $emoji = ($emoji === null || trim($emoji) === '') ? null : trim($emoji);
        if ($emoji !== null && !in_array($emoji, self::ALLOWED_REACTIONS, true)) return null;
        $ex = DB::table('ChatReactions')->where('MessageId', $id)->where('UserName', $username)->first();
        if ($ex && ($emoji === null || $ex->Emoji === $emoji)) DB::table('ChatReactions')->where('Id', $ex->Id)->delete();
        elseif ($ex) DB::table('ChatReactions')->where('Id', $ex->Id)->update(['Emoji' => $emoji]);
        elseif ($emoji !== null) DB::table('ChatReactions')->insert(['MessageId' => $id, 'UserName' => $username, 'Emoji' => $emoji, 'CreatedDate' => self::now()]);
        return self::map([$msg])[0];
    }

    // ================= UNREAD / ✓✓ =================

    public static function unreadCount(string $username, bool $isAdmin): int
    {
        if ($isAdmin) {
            $total = DB::table('ChatMessages as m')->join('ChatConversations as c', 'm.ConversationUserName', '=', 'c.UserName')
                ->where('m.SoftDeleted', 0)->where('m.SenderIsAdmin', 0)->whereColumn('m.Id', '>', 'c.AdminReadId')->count();
        } else {
            $readId = DB::table('ChatConversations')->where('UserName', $username)->value('UserReadId');
            $total = $readId === null ? 0 : self::msgs()->where('ConversationUserName', $username)->where('SenderIsAdmin', 1)->where('Id', '>', $readId)->count();
        }
        $clears = DB::table('ChatClears')->where('UserName', $username)->get();
        $groupClears = [];
        foreach ($clears as $cl) {
            if (self::isGroupKey($cl->Conversation)) { $groupClears[$cl->Conversation] = (int)$cl->ClearedId; continue; }
            $base = DB::table('ChatMessages as m')->join('ChatConversations as c', 'm.ConversationUserName', '=', 'c.UserName')
                ->where('c.UserName', $cl->Conversation)->where('m.SoftDeleted', 0)->where('m.Id', '<=', $cl->ClearedId);
            if ($isAdmin) $total -= $base->where('m.SenderIsAdmin', 0)->whereColumn('m.Id', '>', 'c.AdminReadId')->count();
            elseif ($cl->Conversation === $username) $total -= $base->where('m.SenderIsAdmin', 1)->whereColumn('m.Id', '>', 'c.UserReadId')->count();
        }
        $groups = self::accessibleGroups($username, $isAdmin)->get(['Id', 'IsDirect']);
        $reads = DB::table('ChatGroupMembers')->where('UserName', $username)->pluck('ReadId', 'GroupId')->all();
        foreach ($groups as $g) {
            $key = self::key($g);
            $from = max((int)($reads[$g->Id] ?? 0), $groupClears[$key] ?? 0);
            $total += self::msgs()->where('ConversationUserName', $key)->where('Id', '>', $from)->where('UserName', '!=', $username)->count();
        }
        return max(0, $total);
    }

    public static function markRead(string $c, string $reader, bool $isAdmin, int $lastId): ?array { return self::receipt($c, $reader, $isAdmin, $lastId, true); }
    public static function markDelivered(string $c, string $reader, bool $isAdmin, int $lastId): ?array { return self::receipt($c, $reader, $isAdmin, $lastId, false); }

    private static function receipt(string $conversation, string $reader, bool $readerIsAdmin, int $lastId, bool $read): ?array
    {
        if ($lastId <= 0) return null;
        if (($gid = self::groupIdOf($conversation)) !== null) {
            $g = DB::table('ChatGroups')->where('Id', $gid)->first();
            if (!$g) return null;
            $target = min($lastId, (int)$g->LastMessageId);
            $me = self::member($gid, $reader, false);
            $r = $read ? max($me->ReadId, $target) : (int)$me->ReadId;
            $d = max($me->DeliveredId, max($r, $target));
            if ($r == $me->ReadId && $d == $me->DeliveredId && empty($me->isNew)) return null;
            DB::table('ChatGroupMembers')->where('Id', $me->Id)->update(['ReadId' => $r, 'DeliveredId' => $d]);
            $p = self::minPointers([$gid])[$gid] ?? [0, 0];
            return ['conversation' => self::key($g), 'side' => 'group', 'deliveredUpToId' => $p[1], 'readUpToId' => $p[0]];
        }
        $c = DB::table('ChatConversations')->where('UserName', $conversation)->first();
        if (!$c) return null;
        $t = min($lastId, (int)$c->LastMessageId);
        [$rk, $dk] = $readerIsAdmin ? ['AdminReadId', 'AdminDeliveredId'] : ['UserReadId', 'UserDeliveredId'];
        $r = (int)$c->$rk;
        $d = (int)$c->$dk;
        if ($read && $t > $r) $r = $t;
        $d = max($d, max($r, $t));
        if ($r == $c->$rk && $d == $c->$dk) return null;
        DB::table('ChatConversations')->where('Id', $c->Id)->update([$rk => $r, $dk => $d]);
        return ['conversation' => $conversation, 'side' => $readerIsAdmin ? 'admin' : 'user', 'deliveredUpToId' => $d, 'readUpToId' => $r];
    }

    /** A device connected: everything sent to the user is "delivered" (✓✓). Changed receipts are returned. */
    public static function markAllDelivered(string $username, bool $isAdmin): array
    {
        $out = [];
        $convs = $isAdmin
            ? DB::table('ChatConversations')->whereColumn('AdminDeliveredId', '<', 'LastMessageId')->limit(500)->get()
            : DB::table('ChatConversations')->where('UserName', $username)->whereColumn('UserDeliveredId', '<', 'LastMessageId')->get();
        foreach ($convs as $c) {
            DB::table('ChatConversations')->where('Id', $c->Id)->update([$isAdmin ? 'AdminDeliveredId' : 'UserDeliveredId' => $c->LastMessageId]);
            $out[] = ['conversation' => $c->UserName, 'side' => $isAdmin ? 'admin' : 'user', 'deliveredUpToId' => (int)$c->LastMessageId,
                'readUpToId' => (int)($isAdmin ? $c->AdminReadId : $c->UserReadId)];
        }
        $changed = [];
        foreach (self::accessibleGroups($username, $isAdmin)->where('LastMessageId', '>', 0)->get(['Id', 'LastMessageId', 'IsDirect']) as $g) {
            $m = self::member($g->Id, $username, false);
            if ($m->DeliveredId >= $g->LastMessageId) continue;
            DB::table('ChatGroupMembers')->where('Id', $m->Id)->update(['DeliveredId' => $g->LastMessageId]);
            $changed[$g->Id] = self::key($g);
        }
        if ($changed) {
            $ptrs = self::minPointers(array_keys($changed));
            foreach ($changed as $id => $key) {
                $p = $ptrs[$id] ?? [0, 0];
                $out[] = ['conversation' => $key, 'side' => 'group', 'deliveredUpToId' => $p[1], 'readUpToId' => $p[0]];
            }
        }
        return $out;
    }

    // ================= PRESENCE =================

    public static function setPresence(string $username, bool $online): void
    {
        self::users()->where('UserName', $username)->update(['ChatOnline' => $online ? 1 : 0, 'ChatLastSeen' => self::now()]);
    }

    /** @return array{0:bool,1:?string} */
    public static function supportPresence(): array
    {
        $admins = self::adminQuery()->get(['u.ChatOnline', 'u.ChatLastSeen']);
        $online = false;
        $max = null;
        foreach ($admins as $a) {
            if (self::isOnline($a->ChatOnline, $a->ChatLastSeen)) $online = true;
            if ($a->ChatLastSeen && ($max === null || $a->ChatLastSeen > $max)) $max = $a->ChatLastSeen;
        }
        return [$online, $online ? null : self::iso($max)];
    }

    // ================= GROUPS =================

    private static function userDtos($users, array $admins): array
    {
        $out = [];
        foreach ($users as $u) {
            $out[] = ['userName' => $u->UserName, 'fullName' => trim((string)$u->FullName) === '' ? $u->UserName : $u->FullName,
                'avatarUrl' => self::avatarUrl($u->ProfileImage), 'isAdmin' => isset($admins[mb_strtolower($u->UserName)]),
                'online' => self::isOnline($u->ChatOnline, $u->ChatLastSeen)];
        }
        return $out;
    }

    private static function like(string $s): string { return '%' . str_replace(['%', '_'], ['', ''], $s) . '%'; }

    public static function users_(?string $query): array
    {
        $q = self::users()->where('EmailConfirmed', 1);
        if ($query !== null && trim($query) !== '') {
            $s = self::like(trim($query));
            $q->where(fn ($w) => $w->where('UserName', 'like', $s)->orWhere('FullName', 'like', $s)->orWhere('Email', 'like', $s));
        }
        return self::userDtos($q->orderBy('FullName')->limit(300)->get(), self::adminNames());
    }

    private static function validUserNames($names): array
    {
        $wanted = array_slice(array_values(array_unique(array_filter(array_map(fn ($n) => trim((string)$n), (array)$names), fn ($n) => $n !== ''))), 0, 1000);
        return $wanted ? self::users()->whereIn('UserName', $wanted)->pluck('UserName')->all() : [];
    }

    /** @return array{0:?array,1:?string} */
    public static function createGroup(array $vm, string $creator): array
    {
        $name = trim((string)($vm['name'] ?? ''));
        if ($name === '') return [null, L::t('Qrupun adını yazın.')];
        if (mb_strlen($name) > 100) return [null, L::t('Qrupun adı maksimum 100 simvol ola bilər.')];
        $members = self::validUserNames($vm['members'] ?? []);
        if (!$vm['allUsers'] && !$members) return [null, L::t('Ən azı bir üzv seçin və ya "Bütün istifadəçilər" seçimini işarələyin.')];
        $now = self::now();
        $desc = trim((string)($vm['description'] ?? ''));
        $id = DB::table('ChatGroups')->insertGetId(['Name' => $name, 'Description' => $desc === '' ? null : mb_substr($desc, 0, 300),
            'AllUsers' => $vm['allUsers'] ? 1 : 0, 'AdminsOnly' => $vm['adminsOnly'] ? 1 : 0, 'CreatedBy' => $creator, 'CreatedDate' => $now,
            'LastMessageId' => 0, 'LastMessageDate' => $now, 'IsDirect' => 0]);
        $seen = [];
        foreach (array_merge($members, [$creator]) as $u) {
            if (isset($seen[mb_strtolower($u)])) continue;
            $seen[mb_strtolower($u)] = true;
            DB::table('ChatGroupMembers')->insertOrIgnore(['GroupId' => $id, 'UserName' => $u, 'IsExplicit' => 1, 'ReadId' => 0, 'DeliveredId' => 0, 'JoinedDate' => $now]);
        }
        return [self::group($id, $creator, true), null];
    }

    public static function updateGroup(int $id, array $vm): array
    {
        $g = DB::table('ChatGroups')->where('Id', $id)->where('IsDirect', 0)->first();
        if (!$g) return [null, L::t('Yazışma tapılmadı.')];
        $name = trim((string)($vm['name'] ?? ''));
        if ($name === '') return [null, L::t('Qrupun adını yazın.')];
        $desc = trim((string)($vm['description'] ?? ''));
        DB::table('ChatGroups')->where('Id', $id)->update(['Name' => mb_substr($name, 0, 100), 'Description' => $desc === '' ? null : mb_substr($desc, 0, 300),
            'AllUsers' => $vm['allUsers'] ? 1 : 0, 'AdminsOnly' => $vm['adminsOnly'] ? 1 : 0]);
        foreach (self::validUserNames($vm['members'] ?? []) as $u) self::member($id, $u, true);
        return [self::group($id, '', true), null];
    }

    public static function group(int $id, string $viewer, bool $isAdmin): ?array
    {
        if (!self::canAccessGroup($id, $viewer, $isAdmin)) return null;
        $g = DB::table('ChatGroups')->where('Id', $id)->first();
        if (!$g || $g->IsDirect) return null;
        $names = DB::table('ChatGroupMembers')->where('GroupId', $id)->where('IsExplicit', 1)->pluck('UserName')->all();
        $users = $names ? self::users()->whereIn('UserName', $names)->get() : collect();
        $members = self::userDtos($users, self::adminNames());
        usort($members, fn ($a, $b) => [$b['isAdmin'], $a['fullName']] <=> [$a['isAdmin'], $b['fullName']]);
        return ['conversation' => self::key($g), 'id' => (int)$g->Id, 'name' => $g->Name, 'description' => $g->Description,
            'allUsers' => (bool)$g->AllUsers, 'adminsOnly' => (bool)$g->AdminsOnly, 'createdBy' => $g->CreatedBy,
            'createdDate' => self::iso($g->CreatedDate) ?? '',
            'memberCount' => $g->AllUsers ? self::users()->where('EmailConfirmed', 1)->count() : count($members), 'members' => $members];
    }

    /** Deletes the group and its messages; returns the former audience (to notify). */
    public static function deleteGroup(int $id): ?array
    {
        $g = DB::table('ChatGroups')->where('Id', $id)->where('IsDirect', 0)->first();
        if (!$g) return null;
        $key = self::key($g);
        $aud = self::audience($key);
        $files = DB::table('ChatMessages')->where('ConversationUserName', $key)->whereNotNull('AttachmentUrl')->distinct()->pluck('AttachmentUrl')->all();
        DB::transaction(function () use ($key, $id) {
            DB::table('ChatReactions')->whereIn('MessageId', DB::table('ChatMessages')->where('ConversationUserName', $key)->select('Id'))->delete();
            DB::table('ChatMessages')->where('ConversationUserName', $key)->delete();
            DB::table('ChatGroupMembers')->where('GroupId', $id)->delete();
            DB::table('ChatGroups')->where('Id', $id)->delete();
        });
        foreach ($files as $f) self::deleteFileIfUnused($f);
        return $aud;
    }

    public static function removeMember(int $id, string $userName): ?array
    {
        if (DB::table('ChatGroups')->where('Id', $id)->where('IsDirect', 1)->exists()) return null;
        DB::table('ChatGroupMembers')->where('GroupId', $id)->where('UserName', $userName)->delete();
        return self::group($id, '', true);
    }

    // ================= PROFILE AND MEDIA =================

    public static function profile(string $username): ?array
    {
        $u = self::users()->where('UserName', $username)->first();
        return $u ? ['userName' => $u->UserName, 'fullName' => trim((string)$u->FullName) === '' ? $u->UserName : $u->FullName,
            'email' => $u->Email, 'avatarUrl' => self::avatarUrl($u->ProfileImage), 'about' => $u->ChatAbout] : null;
    }

    public static function updateProfile(string $username, ?string $fullName, ?string $about): array
    {
        $name = trim((string)$fullName);
        if ($name === '') return [null, L::t('Adınızı yazın.')];
        if (mb_strlen($name) > 100) return [null, L::t('Ad maksimum 100 simvol ola bilər.')];
        $about = trim((string)$about) === '' ? null : trim($about);
        if ($about !== null && mb_strlen($about) > 140) return [null, L::t('"Haqqında" maksimum 140 simvol ola bilər.')];
        if (!self::users()->where('UserName', $username)->update(['FullName' => $name, 'ChatAbout' => $about]) && !self::users()->where('UserName', $username)->exists())
            return [null, L::t('İstifadəçi tapılmadı.')];
        return [self::profile($username), null];
    }

    public static function setAvatar(string $username, ?UploadedFile $file): array
    {
        $u = self::users()->where('UserName', $username)->first();
        if (!$u) return [null, L::t('İstifadəçi tapılmadı.')];
        $new = null;
        if ($file) {
            if ($err = Upload::error($file, Upload::IMAGE, self::MAX_AVATAR_BYTES)) return [null, $err];
            $new = Upload::save($file, 'avatars');
        }
        self::users()->where('Id', $u->Id)->update(['ProfileImage' => $new]);
        if ($u->ProfileImage) Upload::delete('avatars', $u->ProfileImage);
        return [self::profile($username), null];
    }

    public static function contact(string $conversation, string $viewer, bool $viewerIsAdmin): ?array
    {
        $c = ['conversation' => $conversation, 'title' => '', 'userName' => null, 'avatarUrl' => null, 'about' => null, 'online' => false,
            'lastSeen' => null, 'isGroup' => false, 'isDirect' => false, 'peerUserName' => null, 'isSupport' => false, 'email' => null,
            'phone' => null, 'mediaCount' => 0, 'audioCount' => 0, 'linkCount' => 0];
        $gid = self::groupIdOf($conversation);
        if (self::isDirectKey($conversation) && $gid !== null) {
            $o = self::directPeers([$gid], $viewer)[$gid] ?? null;
            if (!$o) return null;
            $u = self::users()->where('UserName', $o['userName'])->first();
            $c = array_merge($c, ['isDirect' => true, 'peerUserName' => $o['userName'], 'userName' => $o['userName'], 'title' => $o['title'],
                'avatarUrl' => $o['avatarUrl'], 'about' => $u->ChatAbout ?? null, 'online' => $o['online'], 'lastSeen' => $o['lastSeen']]);
            if ($viewerIsAdmin) { $c['email'] = $u->Email ?? null; $c['phone'] = $u->PhoneNumber ?? null; }
        } elseif ($gid !== null) {
            $g = DB::table('ChatGroups')->where('Id', $gid)->first();
            if (!$g) return null;
            $c = array_merge($c, ['isGroup' => true, 'title' => $g->Name, 'about' => $g->Description]);
        } elseif (!$viewerIsAdmin) {
            [$online, $lastSeen] = self::supportPresence();
            $c = array_merge($c, ['isSupport' => true, 'title' => self::siteTitle(), 'avatarUrl' => self::siteLogo(),
                'about' => L::t('Canlı usta dəstəyi'), 'online' => $online, 'lastSeen' => $lastSeen]);
        } else {
            $u = self::users()->where('UserName', $conversation)->first();
            if (!$u) return null;
            $online = self::isOnline($u->ChatOnline, $u->ChatLastSeen);
            $c = array_merge($c, ['title' => trim((string)$u->FullName) === '' ? $u->UserName : $u->FullName, 'userName' => $u->UserName,
                'avatarUrl' => self::avatarUrl($u->ProfileImage), 'about' => $u->ChatAbout, 'online' => $online,
                'lastSeen' => $online ? null : self::iso($u->ChatLastSeen), 'email' => $u->Email, 'phone' => $u->PhoneNumber]);
        }
        $cleared = self::clearedId($viewer, $conversation);
        $q = fn () => self::msgs()->where('ConversationUserName', $conversation)->where('Id', '>', $cleared);
        $c['mediaCount'] = $q()->whereIn('AttachmentType', ['image', 'video'])->count();
        $c['audioCount'] = $q()->where('AttachmentType', 'audio')->count();
        $c['linkCount'] = $q()->where(fn ($w) => $w->where('Message', 'like', '%http://%')->orWhere('Message', 'like', '%https://%'))->count();
        return $c;
    }

    public static function media(string $conversation, string $viewer, string $kind, ?int $beforeId, int $take): array
    {
        $take = max(1, min(120, $take));
        $cleared = self::clearedId($viewer, $conversation);
        $q = self::msgs()->where('ConversationUserName', $conversation)->where('Id', '>', $cleared);
        match ($kind) {
            'audio' => $q->where('AttachmentType', 'audio'),
            'links' => $q->where(fn ($w) => $w->where('Message', 'like', '%http://%')->orWhere('Message', 'like', '%https://%')),
            default => $q->whereIn('AttachmentType', ['image', 'video']),
        };
        if ($beforeId) $q->where('Id', '<', $beforeId);
        $items = $q->orderByDesc('Id')->limit($take + 1)->get()->all();
        return ['messages' => self::map(array_slice($items, 0, $take)), 'hasMore' => count($items) > $take, 'peer' => null];
    }

    // ================= CLEAR CONVERSATION =================

    private static function clearedId(string $user, string $conversation): int
    {
        return (int)(DB::table('ChatClears')->where('UserName', $user)->where('Conversation', $conversation)->value('ClearedId') ?? 0);
    }

    private static function countUnreadAfter(string $conversation, string $viewer, bool $isAdmin, int $cleared): int
    {
        if (($gid = self::groupIdOf($conversation)) !== null) {
            $readId = (int)(DB::table('ChatGroupMembers')->where('GroupId', $gid)->where('UserName', $viewer)->value('ReadId') ?? 0);
            return self::msgs()->where('ConversationUserName', $conversation)->where('Id', '>', max($readId, $cleared))->where('UserName', '!=', $viewer)->count();
        }
        $c = DB::table('ChatConversations')->where('UserName', $conversation)->first();
        if (!$c) return 0;
        $after = max($isAdmin ? $c->AdminReadId : $c->UserReadId, $cleared);
        return self::msgs()->where('ConversationUserName', $conversation)->where('Id', '>', $after)->where('SenderIsAdmin', $isAdmin ? 0 : 1)->count();
    }

    /** forEveryone = false — only for me; true — technicians only: messages and files are deleted for everyone. */
    public static function clear(string $conversation, string $username, bool $isAdmin, bool $forEveryone): ?string
    {
        if ($forEveryone && !$isAdmin) return L::t('Hamı üçün silməyə yalnız ustaların icazəsi var.');
        if (!$forEveryone) {
            $lastId = (int)(DB::table('ChatMessages')->where('ConversationUserName', $conversation)->max('Id') ?? 0);
            $row = DB::table('ChatClears')->where('UserName', $username)->where('Conversation', $conversation)->first();
            if ($row) DB::table('ChatClears')->where('Id', $row->Id)->update(['ClearedId' => max($row->ClearedId, $lastId), 'ClearedDate' => self::now()]);
            else DB::table('ChatClears')->insert(['UserName' => $username, 'Conversation' => $conversation, 'ClearedId' => $lastId, 'ClearedDate' => self::now()]);
            return null;
        }
        $files = DB::table('ChatMessages')->where('ConversationUserName', $conversation)->whereNotNull('AttachmentUrl')->distinct()->pluck('AttachmentUrl')->all();
        DB::transaction(function () use ($conversation) {
            DB::table('ChatReactions')->whereIn('MessageId', DB::table('ChatMessages')->where('ConversationUserName', $conversation)->select('Id'))->delete();
            DB::table('ChatMessages')->where('ConversationUserName', $conversation)->delete();
            DB::table('ChatClears')->where('Conversation', $conversation)->delete();
            if (($gid = self::groupIdOf($conversation)) !== null) {
                DB::table('ChatGroups')->where('Id', $gid)->update(['LastMessageId' => 0]);
                DB::table('ChatGroupMembers')->where('GroupId', $gid)->update(['ReadId' => 0, 'DeliveredId' => 0]);
            } else {
                DB::table('ChatConversations')->where('UserName', $conversation)->delete();
            }
        });
        foreach ($files as $f) self::deleteFileIfUnused($f);
        return null;
    }

    // ================= NEW CHAT ("+") =================

    public static function people(string $viewer, ?string $query): array
    {
        $q = self::users()->where('EmailConfirmed', 1)->where('UserName', '!=', $viewer);
        if ($query !== null && trim($query) !== '') {
            $s = self::like(mb_substr(trim($query), 0, 100));
            $q->where(fn ($w) => $w->where('UserName', 'like', $s)->orWhere('FullName', 'like', $s));   // no e-mail search (privacy)
        }
        $list = self::userDtos($q->orderBy('FullName')->orderBy('UserName')->limit(200)->get(), self::adminNames());
        usort($list, fn ($a, $b) => [$b['isAdmin'], $b['online'], $a['fullName']] <=> [$a['isAdmin'], $a['online'], $b['fullName']]);
        return $list;
    }

    /** @return array{0:?string,1:?string} [conversation, error] */
    public static function startDirect(string $me, bool $meIsAdmin, ?string $userName): array
    {
        $norm = mb_strtoupper(trim((string)$userName));
        if ($norm === '') return [null, L::t('İstifadəçi tapılmadı.')];
        $other = self::users()->where('NormalizedUserName', $norm)->where('EmailConfirmed', 1)->value('UserName');
        if (!$other) return [null, L::t('İstifadəçi tapılmadı.')];
        if (strcasecmp($other, $me) === 0) return [null, L::t('Özünüzə yaza bilməzsiniz.')];
        $otherIsAdmin = isset(self::adminNames()[mb_strtolower($other)]);
        if ($meIsAdmin && !$otherIsAdmin) return [$other, null];
        if (!$meIsAdmin && $otherIsAdmin) return [$me, null];

        $pair = [mb_strtolower($me), mb_strtolower($other)];
        sort($pair, SORT_STRING);
        $dk = $pair[0] . '|' . $pair[1];
        $g = DB::table('ChatGroups')->where('IsDirect', 1)->where('DirectKey', $dk)->first();
        if (!$g) {
            $now = self::now();
            DB::table('ChatGroups')->insertOrIgnore(['Name' => L::t('Şəxsi yazışma'), 'IsDirect' => 1, 'DirectKey' => $dk, 'CreatedBy' => $me,
                'CreatedDate' => $now, 'LastMessageDate' => $now, 'LastMessageId' => 0, 'AllUsers' => 0, 'AdminsOnly' => 0]);
            $g = DB::table('ChatGroups')->where('IsDirect', 1)->where('DirectKey', $dk)->first();
        }
        foreach ([$me, $other] as $u) self::member($g->Id, $u, true);
        return [self::key($g), null];
    }

    // ================= BROADCAST =================

    public static function broadcast(?string $message, ?UploadedFile $file, string $admin): array
    {
        $text = self::normalize($message);
        if ($text === null && !$file) return [[], L::t('Mesaj və ya fayl əlavə edin.')];
        if ($text !== null && mb_strlen($text) > self::MAX_MESSAGE_LENGTH) return [[], L::t('Mesaj maksimum {0} simvol ola bilər.', self::MAX_MESSAGE_LENGTH)];
        $admins = self::adminNames();
        $recipients = array_values(array_filter(self::users()->where('EmailConfirmed', 1)->pluck('UserName')->all(), fn ($u) => !isset($admins[mb_strtolower($u)])));
        if (!$recipients) return [[], L::t('Mesaj göndəriləcək istifadəçi yoxdur.')];
        $url = $type = null;
        if ($file) {
            [$url, $type, $err] = self::saveFile($file);
            if ($err) return [[], $err];
        }
        $now = self::now();
        $ids = DB::transaction(function () use ($recipients, $text, $admin, $url, $type, $now) {
            $ids = [];
            foreach ($recipients as $user) {
                $id = DB::table('ChatMessages')->insertGetId(['Message' => $text, 'UserName' => $admin, 'ConversationUserName' => $user,
                    'SenderIsAdmin' => 1, 'AttachmentUrl' => $url, 'AttachmentType' => $type, 'CreatedDate' => $now, 'IsEdited' => 0, 'SoftDeleted' => 0]);
                $c = self::conversationRowFor($user);
                DB::table('ChatConversations')->where('Id', $c->Id)->update(['LastMessageId' => $id, 'LastMessageDate' => $now,
                    'AdminReadId' => max($c->AdminReadId, $id), 'AdminDeliveredId' => max($c->AdminDeliveredId, $id)]);
                $ids[] = $id;
            }
            return $ids;
        });
        return [self::map(DB::table('ChatMessages')->whereIn('Id', $ids)->orderBy('Id')->get()->all()), null];
    }

    // ================= HELPERS =================

    /** Messages → DTOs; replies and reactions loaded in one query each. */
    public static function map(array $items): array
    {
        if (!$items) return [];
        $ids = array_map(fn ($m) => $m->Id, $items);
        $replyIds = array_values(array_unique(array_filter(array_map(fn ($m) => $m->ReplyToId, $items))));
        $replies = $replyIds ? self::msgs()->whereIn('Id', $replyIds)->get()->keyBy('Id') : collect();
        $reactions = [];
        if (count($ids) <= 500) {
            foreach (DB::table('ChatReactions')->whereIn('MessageId', $ids)->orderBy('Id')->get() as $r) {
                $reactions[$r->MessageId][$r->Emoji][] = $r->UserName;
            }
        }
        return array_map(function ($m) use ($replies, $reactions) {
            $reply = null;
            if ($m->ReplyToId) {
                $r = $replies[$m->ReplyToId] ?? null;
                $reply = $r ? ['id' => (int)$r->Id, 'userName' => $r->UserName, 'isAdmin' => (bool)$r->SenderIsAdmin,
                    'message' => $r->Message === null ? null : (mb_strlen($r->Message) > self::REPLY_SNIPPET ? mb_substr($r->Message, 0, self::REPLY_SNIPPET) . '…' : $r->Message),
                    'attachmentType' => $r->AttachmentType, 'deleted' => false]
                    : ['id' => (int)$m->ReplyToId, 'userName' => '', 'isAdmin' => false, 'message' => null, 'attachmentType' => null, 'deleted' => true];
            }
            $rx = [];
            foreach ($reactions[$m->Id] ?? [] as $emoji => $users) $rx[] = ['emoji' => (string)$emoji, 'users' => $users];
            return [
                'id' => (int)$m->Id, 'conversation' => $m->ConversationUserName ?? '', 'userName' => $m->UserName, 'message' => $m->Message,
                'isAdmin' => (bool)$m->SenderIsAdmin, 'attachmentUrl' => $m->AttachmentUrl, 'attachmentType' => $m->AttachmentType,
                'isEdited' => (bool)$m->IsEdited, 'date' => substr($m->CreatedDate, 0, 10), 'time' => substr($m->CreatedDate, 11, 5),
                'replyTo' => $reply, 'reactions' => $rx,
            ];
        }, $items);
    }

    /** Short text for the list and notifications. */
    public static function preview(object $m): string
    {
        if ($m->Message !== null && trim($m->Message) !== '')
            return mb_strlen($m->Message) > 120 ? mb_substr($m->Message, 0, 120) . '…' : $m->Message;
        return match ($m->AttachmentType) {
            'audio' => '🎤 ' . L::t('Səs mesajı'),
            'video' => '🎬 ' . L::t('Video'),
            'image' => '📷 ' . L::t('Şəkil'),
            default => '',
        };
    }

    /** @return array{0:?string,1:?string,2:?string} [url, type, error] */
    private static function saveFile(UploadedFile $file): array
    {
        $kind = Upload::detectKind($file);
        if (!$kind) return [null, null, L::t('Yalnız şəkil (jpg, png, webp), video (mp4, webm, mov) və ya səs mesajı göndərilə bilər.')];
        $max = match ($kind) { Upload::IMAGE => self::MAX_IMAGE_BYTES, Upload::AUDIO => self::MAX_AUDIO_BYTES, default => self::MAX_VIDEO_BYTES };
        if ($err = Upload::error($file, $kind, $max)) return [null, null, $err];
        $name = Upload::save($file, 'chat');
        return ['/uploads/chat/' . $name, $kind, null];
    }

    /** The file is removed only when no other message (e.g. a broadcast) still uses it. */
    private static function deleteFileIfUnused(?string $url): void
    {
        if (!$url) return;
        if (DB::table('ChatMessages')->where('AttachmentUrl', $url)->exists()) return;
        self::deleteFile($url);
    }

    private static function deleteFile(?string $url): void
    {
        if ($url && str_starts_with($url, '/uploads/chat/')) Upload::delete('chat', basename($url));
    }
}
