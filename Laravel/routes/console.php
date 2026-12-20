<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

// Tells Bing / Yandex (IndexNow) about the site's public pages in all languages. Run after content changes.
Artisan::command('de:indexnow', function () {
    $key = config('services.indexnow');
    if (!$key) { $this->error('INDEXNOW_KEY is not set in .env'); return 1; }
    $base = \App\Support\Seo::base();
    $urls = [];
    foreach (array_keys(\App\Support\Seo::PAGES) as $p)
        foreach (array_keys(\App\Support\L::LANGUAGES) as $l) $urls[] = \App\Support\Seo::url($p, $l);
    $r = Http::timeout(30)->post('https://api.indexnow.org/indexnow', [
        'host' => parse_url($base, PHP_URL_HOST), 'key' => $key, 'keyLocation' => $base . '/indexnow.txt', 'urlList' => $urls,
    ]);
    $this->info('IndexNow: HTTP ' . $r->status() . ' (' . count($urls) . ' URLs)');
    return $r->successful() ? 0 : 1;
})->purpose('Send public page URLs to IndexNow (Bing, Yandex)');
