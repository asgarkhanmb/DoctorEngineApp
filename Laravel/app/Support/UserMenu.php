<?php
namespace App\Support;

/**
 * The menu under the user's name — one list for the site header, the mobile menu and the admin panel,
 * so it looks the same everywhere. Admins get the "Usta paneli" items and the admin panel link on top.
 * Each item: [href, icon, label (az, translated with t())] or null for a divider.
 */
final class UserMenu
{
    public static function items(bool $isAdmin): array
    {
        $items = [
            ['/Account/Profile', 'fa-regular fa-id-card', 'user.profile'],
            ['/Chat', 'fa-regular fa-comments', 'user.chat'],
            ['/Reservation', 'fa-regular fa-calendar-check', 'user.book'],
            null,
            ['/My#garage', 'fa-solid fa-car', 'Mənim avtomobilim'],
            ['/My#repairs', 'fa-solid fa-screwdriver-wrench', 'Təmirlərim'],
            ['/My#warranties', 'fa-solid fa-shield-halved', 'Zəmanətlərim'],
            ['/My#notifications', 'fa-regular fa-bell', 'Bildirişlər'],
            null,
            ['/My#reels', 'fa-solid fa-clapperboard', 'Videolar'],
            ['/My#saved', 'fa-regular fa-bookmark', 'Saxlanılanlar'],
            ['/My#reviews', 'fa-regular fa-star', 'Rəylər'],
            ['/My#scan', 'fa-solid fa-qrcode', 'QR skan'],
        ];
        if ($isAdmin) {
            $items = array_merge([['/Admin', 'fa-solid fa-gauge-high', 'user.adminPanel'], null], $items, [null,
                ['/My#admin/reviews', 'fa-solid fa-user-shield', 'Rəyləri yoxla'],
                ['/My#admin/reel-new', 'fa-solid fa-circle-plus', 'Video əlavə et'],
            ]);
        }
        return $items;
    }
}
