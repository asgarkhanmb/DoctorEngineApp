<?php
namespace App\Hubs;

use App\Services\ChatNotifier;
use App\Services\ChatService;
use App\Support\Hub;

/**
 * /chatHub — logged-in users only.
 *  - customer: own group "chat-u-{name}", technicians: "chat-admins"; everybody also "chat-self-{name}" (own devices)
 * Server → client: ReceiveMessage, EditMessage, DeleteMessage, Receipt, Typing, Presence, ConversationUpdated/Changed/Cleared/Removed
 * Client → server: Typing(conversation, isTyping), Heartbeat()
 */
class ChatHub extends BaseHub
{
    public const NAME = 'chatHub';
    public const ADMINS = 'chat-admins';
    public static function userGroup(string $u): string { return 'chat-u-' . mb_strtolower($u); }
    public static function selfGroup(string $u): string { return 'chat-self-' . mb_strtolower($u); }

    public function methods(): array { return ['typing', 'heartbeat']; }
    public function requiresLogin(): bool { return true; }

    public function connected(object $conn): void
    {
        $me = $conn->UserName;
        if ($me === null) return;
        $admin = $this->isAdmin($conn);
        Hub::addToGroup($conn->Id, $admin ? self::ADMINS : self::userGroup($me));
        Hub::addToGroup($conn->Id, self::selfGroup($me));
        if (count(Hub::userConnections(self::NAME, $me)) <= 1) {
            ChatService::setPresence($me, true);
            self::broadcastPresence($me, $admin, true);
        } else {
            ChatService::setPresence($me, true);
        }
        try {
            foreach (ChatService::markAllDelivered($me, $admin) as $r) ChatNotifier::receipt($r);
        } catch (\Throwable $e) { report($e); }
    }

    public function disconnected(object $conn): void
    {
        $me = $conn->UserName;
        if ($me === null) return;
        if (count(Hub::userConnections(self::NAME, $me)) === 0) {
            ChatService::setPresence($me, false);
            self::broadcastPresence($me, (bool)$conn->IsAdmin, false);
        }
    }

    public function heartbeat(object $conn)
    {
        if ($conn->UserName !== null) ChatService::setPresence($conn->UserName, true);
        return null;
    }

    public function typing(object $conn, $conversation = null, $isTyping = false)
    {
        $me = $conn->UserName;
        if ($me === null) return null;
        $admin = $this->isAdmin($conn);
        $isTyping = (bool)$isTyping;
        if (ChatService::isGroupKey($conversation)) {
            $key = ChatService::resolve($me, $admin, $conversation);
            if ($key === null) return null;
            ChatNotifier::sendTo(ChatService::audience($key), 'Typing',
                [['conversation' => $key, 'fromAdmin' => $admin, 'userName' => $me, 'isTyping' => $isTyping, 'isGroup' => true]], $conn->Id);
            return null;
        }
        if ($admin) {
            if (!is_string($conversation) || trim($conversation) === '' || strlen($conversation) > 256) return null;
            $p = ['conversation' => $conversation, 'fromAdmin' => true, 'userName' => $me, 'isTyping' => $isTyping];
            Hub::toGroup(self::NAME, self::userGroup($conversation), 'Typing', [$p]);
            Hub::toGroup(self::NAME, self::ADMINS, 'Typing', [$p], $conn->Id);
        } else {
            Hub::toGroup(self::NAME, self::ADMINS, 'Typing', [['conversation' => $me, 'fromAdmin' => false, 'userName' => $me, 'isTyping' => $isTyping]]);
        }
        return null;
    }

    private static function broadcastPresence(string $user, bool $admin, bool $online): void
    {
        if ($admin) {
            [$on, $lastSeen] = ChatService::supportPresence();
            Hub::toAll(self::NAME, 'Presence', [['conversation' => null, 'isSupport' => true, 'online' => $on, 'lastSeen' => $lastSeen]]);
        } else {
            Hub::toGroup(self::NAME, self::ADMINS, 'Presence', [['conversation' => $user, 'isSupport' => false, 'online' => $online,
                'lastSeen' => $online ? null : str_replace(' ', 'T', now_az())]]);
        }
    }
}
