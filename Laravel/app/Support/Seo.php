<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Search engines: canonical / hreflang URLs, page descriptions, schema.org (AutoRepair), robots.txt, sitemap.xml. */
final class Seo
{
    /** Public pages in the sitemap: path => key in strings.json (seo.<key>.title / seo.<key>.desc). */
    public const PAGES = ['' => 'home', 'About' => 'about', 'Service' => 'service', 'Contact' => 'contact', 'Reservation' => 'reservation'];

    /** Not for search results (X-Robots-Tag: noindex). /Reservation itself is public, its sub-pages are not. */
    private const PRIVATE = ['Account', 'My', 'Chat', 'Call', 'Admin', 'api', 'hub', 'Language', 'track', 'warranty', 'Reservation/', 'Error', 'Home/Error', 'reel'];

    public static function base(): string { return rtrim(config('app.url') ?: 'https://doctorengine.az', '/'); }

    public static function isPrivate(string $path): bool
    {
        $p = trim($path, '/');
        foreach (self::PRIVATE as $x) {
            if (str_ends_with($x, '/') ? stripos($p . '/', $x) === 0 && strcasecmp($p . '/', $x) !== 0 : (strcasecmp($p, $x) === 0 || stripos($p, $x . '/') === 0)) return true;
        }
        return false;
    }

    /** Proper-case path of the current public page ("about" → "About"), null when it is not one of PAGES. */
    public static function page(): ?string
    {
        $p = trim(request()->path(), '/');
        foreach (array_keys(self::PAGES) as $k) if (strcasecmp($p, $k) === 0) return $k;
        return null;
    }

    /** Address of a page in a language: az has no parameter (x-default), others ?lang=xx. */
    public static function url(string $path, string $lang = 'az'): string
    {
        return self::base() . '/' . $path . ($lang === L::DEFAULT ? '' : '?lang=' . $lang);
    }

    public static function contact(): ?object { return Site::contact(); }

    /** Brand without the domain ("DoctorEngine.az" → "DoctorEngine"): Google matches the query "doctorengine" to it, not to "DoctorEngine.az". */
    public static function brand(): string
    {
        $n = trim((string)(site()->SiteName ?? "")) ?: "DoctorEngine";
        return preg_replace("/\\.(az|com|net|org)$/i", "", $n) ?: $n;
    }

    /** Other spellings people search for: "Doctor Engine", "DoctorEngine.az". */
    public static function alternateNames(): array
    {
        $b = self::brand();
        $spaced = trim(preg_replace("/(?<=[a-z])(?=[A-Z])/", " ", $b));
        $host = parse_url(self::base(), PHP_URL_HOST) ?: "";
        $all = [$spaced, trim((string)site()->SiteName), $host];
        $all = array_filter($all, fn ($x) => $x !== "" && strcasecmp($x, $b) !== 0);
        return array_values(array_intersect_key($all, array_unique(array_map("strtolower", $all))));
    }

    /** schema.org AutoRepair (Google: business name, address, hours, phone, map pin). */
    public static function business(): array
    {
        $site = site();
        $c = self::contact();
        $base = self::base();
        $logo = empty($site->LogoImage) ? $base . '/img/icons/icon-512.png' : $base . '/uploads/site/' . $site->LogoImage;
        $d = ['@context' => 'https://schema.org', '@type' => 'AutoRepair', '@id' => $base . '/#business',
            'name' => self::brand(), 'alternateName' => self::alternateNames(), 'url' => $base . '/', 'logo' => $logo, 'image' => [$logo],
            'description' => L::t('seo.home.desc'), 'currenciesAccepted' => 'AZN',
            'areaServed' => ['@type' => 'City', 'name' => 'Bakı']];
        $slide = DB::table('Sliders')->where('SoftDeleted', 0)->orderBy('Id')->value('Image1');
        if ($slide) $d['image'][] = $base . '/uploads/sliders/' . $slide;
        if ($c) {
            if (!empty($c->Phone)) $d['telephone'] = str_replace(' ', '', $c->Phone);
            if (!empty($c->Email)) $d['email'] = $c->Email;
            if (!empty($c->Address)) $d['address'] = self::address($c->Address);
            $hours = [];
            $groups = [[['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], $c->Weekdays ?? ''], [['Saturday', 'Sunday'], $c->Weekend ?? '']];
            foreach ($groups as [$days, $time]) {
                if (preg_match('/(\d{1,2}:\d{2})\s*[-–]\s*(\d{1,2}:\d{2})/u', (string)$time, $m))
                    $hours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $days, 'opens' => $m[1], 'closes' => $m[2]];
            }
            if ($hours) $d['openingHoursSpecification'] = $hours;
            $same = [];
            foreach (['Facebook', 'TikTok', 'YouTube'] as $k) {
                $u = trim((string)($c->$k ?? ''));
                // a bare "https://www.youtube.com" is not a profile
                if ($u !== '' && preg_match('~^https?://[^/]+/.+~', $u)) $same[] = $u;
            }
            if ($same) $d['sameAs'] = $same;
        }
        $map = DB::table('Maps')->orderBy('Id')->value('MapUrl');
        // Google Maps embed: !2d = longitude, !3d = latitude (in any order)
        //  or a simple ?q=lat,lng link
        $ll = null;
        if ($map && preg_match('/!3d(-?\d+\.\d+)/', $map, $la) && preg_match('/!2d(-?\d+\.\d+)/', $map, $lo)) $ll = [$la[1], $lo[1]];
        elseif ($map && preg_match('/[?&](?:q|ll)=(-?\d+\.\d+),\s*(-?\d+\.\d+)/', $map, $q)) $ll = [$q[1], $q[2]];
        if ($ll) {
            $lat = round((float)$ll[0], 6); $lng = round((float)$ll[1], 6);
            $d['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $lat, 'longitude' => $lng];
            $d['hasMap'] = "https://www.google.com/maps?q=$lat,$lng";
        }
        return $d;
    }

    /** "AZ1000, Bakı, Nərimanov r., Nzs qəsəbəsi" → PostalAddress */
    private static function address(string $a): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $a)), fn ($x) => $x !== ''));
        $out = ['@type' => 'PostalAddress', 'addressCountry' => 'AZ'];
        if ($parts && preg_match('/^AZ\s?\d{4}$/i', $parts[0])) $out['postalCode'] = strtoupper(str_replace(' ', '', array_shift($parts)));
        if ($parts) $out['addressLocality'] = array_shift($parts);
        if ($parts) $out['streetAddress'] = implode(', ', $parts);
        return $out;
    }

    public static function website(): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => self::base() . '/#website', 'name' => self::brand(), 'alternateName' => self::alternateNames(),
            'url' => self::base() . '/', 'inLanguage' => array_keys(L::LANGUAGES), 'publisher' => ['@id' => self::base() . '/#business']];
    }

    public static function json(array $d): string
    {
        return json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }

    public static function robots(): string
    {
        return "User-agent: *\nAllow: /\nDisallow: /Admin\nDisallow: /api/\nDisallow: /hub/\nDisallow: /Language/\n\nSitemap: " . self::base() . "/sitemap.xml\n";
    }

    public static function sitemap(): string
    {
        $last = DB::table('Sliders')->max('CreatedDate');
        foreach (['ServiceCategories', 'Abouts', 'Informs', 'ContactInfos', 'Technicians'] as $t) {
            try { $v = DB::table($t)->max('CreatedDate'); if ($v && $v > $last) $last = $v; } catch (\Throwable) {}
        }
        $lastmod = $last ? substr((string)$last, 0, 10) : null;
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach (array_keys(self::PAGES) as $p) {
            foreach (array_keys(L::LANGUAGES) as $lang) {
                $x .= "  <url>\n    <loc>" . e(self::url($p, $lang)) . "</loc>\n";
                if ($lastmod) $x .= "    <lastmod>$lastmod</lastmod>\n";
                foreach (array_keys(L::LANGUAGES) as $alt) $x .= '    <xhtml:link rel="alternate" hreflang="' . $alt . '" href="' . e(self::url($p, $alt)) . "\"/>\n";
                $x .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . e(self::url($p)) . "\"/>\n";
                $x .= '    <priority>' . ($p === '' ? '1.0' : '0.8') . "</priority>\n  </url>\n";
            }
        }
        return $x . "</urlset>\n";
    }
}
