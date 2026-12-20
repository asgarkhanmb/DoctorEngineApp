<?php
namespace App\Services;

use App\Hubs\ChatHub;
use App\Support\Hub;

/**
 * Chat events only to the conversation's participants (port of ChatNotifier):
 *  - private: that customer + technicians; group: members + technicians ("all users" group — everyone); direct "d:": the two members only.
 */
final class ChatNotifier
{
    /** @return string[] hub targets */
    public static function targets(array $aud): array
    {
        if ($aud['everyone']) return ['all'];
        if ($aud['private']) return array_values(array_unique(array_map(fn ($u) => 'g:' . ChatHub::selfGroup($u), $aud['userNames'])));
        $t = array_map(fn ($u) => 'g:' . ChatHub::userGroup($u), $aud['userNames']);
        $t[] = 'g:' . ChatHub::ADMINS;
        return array_values(array_unique($t));
    }

    public static function sendTo(array $aud, string $method, array $args, ?string $except = null): void
    {
        Hub::send(ChatHub::NAME, self::targets($aud), $method, $args, $except);
    }

    private static function to(string $conversation, string $method, array $args): array
    {
        $aud = ChatService::audience($conversation);
        self::sendTo($aud, $method, $args);
        return $aud;
    }

    public static function messageCreated(array $m): void
    {
        $aud = self::to($m['conversation'], 'ReceiveMessage', [$m]);
        self::changed($m['conversation'], $aud);
    }

    public static function messageChanged(array $m): void { self::to($m['conversation'], 'EditMessage', [$m]); }

    public static function messageDeleted(string $conversation, int $id): void
    {
        $aud = self::to($conversation, 'DeleteMessage', [$id]);
        self::changed($conversation, $aud);
    }

    public static function receipt(array $r): void
    {
        $aud = self::to($r['conversation'], 'Receipt', [$r]);
        self::changed($r['conversation'], $aud);
    }

    public static function cleared(string $conversation, string $byUser, bool $forEveryone): void
    {
        $targets = $forEveryone ? self::targets(ChatService::audience($conversation)) : ['g:' . ChatHub::selfGroup($byUser)];
        Hub::send(ChatHub::NAME, $targets, 'ConversationCleared', [['conversation' => $conversation, 'forEveryone' => $forEveryone]]);
        Hub::send(ChatHub::NAME, $targets, 'ConversationChanged', [$conversation]);
    }

    public static function groupChanged(string $conversation): void { self::changed($conversation, ChatService::audience($conversation)); }

    public static function groupRemoved(string $conversation, array $aud): void { self::sendTo($aud, 'ConversationRemoved', [$conversation]); }

    private static function changed(string $conversation, array $aud): void
    {
        try {
            self::sendTo($aud, 'ConversationChanged', [$conversation]);
            if ($row = ChatService::conversationRow($conversation))
                Hub::toGroup(ChatHub::NAME, ChatHub::ADMINS, 'ConversationUpdated', [$row]);
        } catch (\Throwable $e) { report($e); }
    }
}
