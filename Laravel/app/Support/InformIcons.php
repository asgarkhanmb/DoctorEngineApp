<?php
namespace App\Support;

/**
 * "Üstünlüklər" kartları üçün hazır ikonlar (Font Awesome 6, saytda artıq yüklənir).
 * Informs.Icon sütununda iki cür dəyər ola bilər:
 *   "/uploads/inform/x.png"     — admin özü şəkil yükləyib (köhnə üsul)
 *   "fa:fa-solid fa-award"      — hazır ikon seçilib
 * Sxem dəyişmir; köhnə PNG ikonlar olduğu kimi işləyir.
 */
final class InformIcons
{
    public const PREFIX = 'fa:';

    /** class => Azərbaycanca ad (seçici pəncərəsində ipucu) */
    public const LIST = [
        'fa-solid fa-award' => 'Keyfiyyət',
        'fa-solid fa-medal' => 'Medal',
        'fa-solid fa-certificate' => 'Sertifikat',
        'fa-solid fa-star' => 'Ulduz',
        'fa-solid fa-thumbs-up' => 'Bəyənmə',
        'fa-solid fa-circle-check' => 'Təsdiq',
        'fa-solid fa-shield-halved' => 'Zəmanət',
        'fa-solid fa-gem' => 'Premium',
        'fa-solid fa-user-gear' => 'Usta',
        'fa-solid fa-users' => 'Komanda',
        'fa-solid fa-user-tie' => 'Ekspert',
        'fa-solid fa-handshake' => 'Etibar',
        'fa-solid fa-screwdriver-wrench' => 'Təmir',
        'fa-solid fa-wrench' => 'Açar',
        'fa-solid fa-toolbox' => 'Alətlər',
        'fa-solid fa-gears' => 'Mühərrik',
        'fa-solid fa-oil-can' => 'Yağ',
        'fa-solid fa-car-battery' => 'Akkumulyator',
        'fa-solid fa-car' => 'Avtomobil',
        'fa-solid fa-car-side' => 'Maşın',
        'fa-solid fa-truck-pickup' => 'Pikap',
        'fa-solid fa-laptop-code' => 'Diaqnostika',
        'fa-solid fa-microchip' => 'Elektronika',
        'fa-solid fa-magnifying-glass' => 'Yoxlama',
        'fa-solid fa-gauge-high' => 'Sürət',
        'fa-solid fa-bolt' => 'Tez',
        'fa-solid fa-clock' => 'Vaxt',
        'fa-solid fa-calendar-check' => 'Rezervasiya',
        'fa-solid fa-hand-holding-dollar' => 'Sərfəli qiymət',
        'fa-solid fa-tags' => 'Endirim',
        'fa-solid fa-headset' => 'Dəstək',
        'fa-solid fa-heart' => 'Qayğı',
    ];

    public static function isFa(?string $icon): bool
    {
        return is_string($icon) && str_starts_with($icon, self::PREFIX);
    }

    /** "fa:fa-solid fa-award" → "fa-solid fa-award" (yalnız siyahıdakı ikonlar) */
    public static function cls(?string $icon): ?string
    {
        if (!self::isFa($icon)) return null;
        $c = substr($icon, strlen(self::PREFIX));
        return isset(self::LIST[$c]) ? $c : null;
    }

    /** Formdan gələn seçim: siyahıdadırsa "fa:..." qaytarır, yoxsa null */
    public static function fromInput(?string $cls): ?string
    {
        $cls = trim((string)$cls);
        return isset(self::LIST[$cls]) ? self::PREFIX . $cls : null;
    }
}
