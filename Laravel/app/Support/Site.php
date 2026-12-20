<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Site settings (name, logo), contact info and WhatsApp — read once per request, settings cached 30 min. */
final class Site
{
    public const DEFAULT_NAME = 'DoctorEngine.Az';
    public const DEFAULT_ICON = 'fa-solid fa-car';
    public const ICONS = [
        'fa-solid fa-car' => 'Maşın', 'fa-solid fa-car-side' => 'Maşın (yan)', 'fa-solid fa-car-rear' => 'Maşın (arxa)',
        'fa-solid fa-truck-pickup' => 'Pikap', 'fa-solid fa-gears' => 'Dişlilər', 'fa-solid fa-gear' => 'Dişli',
        'fa-solid fa-screwdriver-wrench' => 'Alətlər', 'fa-solid fa-wrench' => 'Açar', 'fa-solid fa-toolbox' => 'Alət qutusu',
        'fa-solid fa-oil-can' => 'Yağ', 'fa-solid fa-gauge-high' => 'Spidometr', 'fa-solid fa-bolt' => 'İldırım',
        'fa-solid fa-fire-flame-curved' => 'Alov', 'fa-solid fa-car-battery' => 'Akkumulyator', 'fa-solid fa-gas-pump' => 'Yanacaq',
        'fa-solid fa-road' => 'Yol', 'fa-solid fa-shield-halved' => 'Qalxan', 'fa-solid fa-star' => 'Ulduz',
        'fa-solid fa-heart-pulse' => 'Diaqnostika', 'fa-solid fa-stethoscope' => 'Stetoskop', 'fa-solid fa-microchip' => 'Elektronika',
        'fa-solid fa-temperature-half' => 'Temperatur', 'fa-solid fa-circle-nodes' => 'Sistem', 'fa-solid fa-flag-checkered' => 'Finiş',
    ];

    private static ?object $settings = null;
    private static $contact = false;
    private static $whatsapp = false;

    public static function settings(): object
    {
        if (self::$settings) return self::$settings;
        try {
            $s = Cache::remember('site:settings', 1800, fn () => DB::table('SiteSettings')->orderBy('Id')->first());
        } catch (\Throwable) { $s = null; }
        return self::$settings = $s ?: (object)['Id' => 0, 'SiteName' => self::DEFAULT_NAME, 'LogoIcon' => self::DEFAULT_ICON, 'LogoImage' => null];
    }

    public static function forget(): void { Cache::forget('site:settings'); self::$settings = null; }

    public static function name(): string
    {
        try { return self::settings()->SiteName ?: 'DoctorEngine.az'; } catch (\Throwable) { return 'DoctorEngine.az'; }
    }

    public static function contact(): ?object
    {
        if (self::$contact === false) self::$contact = DB::table('ContactInfos')->orderBy('Id')->first();
        return self::$contact;
    }

    public static function whatsapp(): ?object
    {
        if (self::$whatsapp === false) self::$whatsapp = DB::table('WhatsappSettings')->orderBy('Id')->first();
        return self::$whatsapp;
    }
}
