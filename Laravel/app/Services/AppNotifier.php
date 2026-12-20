<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * App notifications ("heart" list in the account page / apps): written to Notifications.
 * Mobile push (FCM / APNs) of the ASP.NET site is not used here — the apps read the list on their next check.
 */
final class AppNotifier
{
    public const SYSTEM_ACTOR = 'doctorengine';

    public static function notify(string $to, string $type, string $actor = self::SYSTEM_ACTOR, ?int $reelId = null, ?int $commentId = null,
                                  ?string $snippet = null, ?int $refId = null, ?string $refCode = null): void
    {
        if (trim($to) === '' || strcasecmp($to, $actor) === 0) return;
        if ($snippet !== null && mb_strlen($snippet) > 200) $snippet = mb_substr($snippet, 0, 199) . '…';
        DB::table('Notifications')->insert(['UserName' => $to, 'ActorUserName' => $actor, 'Type' => $type, 'ReelId' => $reelId,
            'CommentId' => $commentId, 'Snippet' => $snippet, 'IsRead' => 0, 'CreatedDate' => now_az(), 'RefCode' => $refCode, 'RefId' => $refId]);
    }
}
