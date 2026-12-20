@php $site = site(); $inlineChat = $inlineChat ?? false; @endphp
<!DOCTYPE html>
<html lang="{{ \App\Support\L::lang() }}">
<head>
    <meta charset="utf-8" />

    @php
        // search engines: each public page has its own title/description, a canonical address and its 4 language versions
        $seoPage = \App\Support\Seo::page();
        $seoKey = $seoPage === null ? null : \App\Support\Seo::PAGES[$seoPage];
        $seoLang = \App\Support\L::lang();
        $seoTitle = $seoKey ? t("seo.$seoKey.title", \App\Support\Seo::brand()) : t($title ?? '') . ' — ' . $site->SiteName;
        $seoDesc = $seoKey ? t("seo.$seoKey.desc", \App\Support\Seo::brand()) : t('layout.metaDesc', $site->SiteName);
        $seoImage = \App\Support\Seo::base() . (empty($site->LogoImage) ? '/img/icons/icon-512.png' : '/uploads/site/' . $site->LogoImage);
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}" />
    @if ($seoPage !== null)
        <link rel="canonical" href="{{ \App\Support\Seo::url($seoPage, $seoLang) }}" />
        @foreach (array_keys(\App\Support\L::LANGUAGES) as $alt)
            <link rel="alternate" hreflang="{{ $alt }}" href="{{ \App\Support\Seo::url($seoPage, $alt) }}" />
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ \App\Support\Seo::url($seoPage) }}" />
    @else
        <meta name="robots" content="noindex" />
    @endif
    @if (config('services.google.verification'))
        <meta name="google-site-verification" content="{{ config('services.google.verification') }}" />
    @endif
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="{{ \App\Support\Seo::brand() }}" />
    <meta property="og:title" content="{{ $seoTitle }}" />
    <meta property="og:description" content="{{ $seoDesc }}" />
    <meta property="og:url" content="{{ \App\Support\Seo::url($seoPage ?? trim(request()->path(), '/'), $seoLang) }}" />
    <meta property="og:image" content="{{ $seoImage }}" />
    <meta property="og:locale" content="{{ ['az' => 'az_AZ', 'en' => 'en_US', 'ru' => 'ru_RU', 'tr' => 'tr_TR'][$seoLang] ?? 'az_AZ' }}" />
    <meta name="twitter:card" content="summary" />
    @if ($seoKey === 'home' || $seoKey === 'contact')
        <script type="application/ld+json">{!! \App\Support\Seo::json(\App\Support\Seo::business()) !!}</script>
    @endif
    @if ($seoKey === 'home')
        <script type="application/ld+json">{!! \App\Support\Seo::json(\App\Support\Seo::website()) !!}</script>
    @endif
    <meta name="theme-color" content="#0B2154" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <!-- Multi-language: JS texts (window.DE_I18N) and deT("...") — before every script -->
    <script src="/Language/Js?lang={{ \App\Support\L::lang() }}&v={{ \App\Support\L::jsVersion() }}"></script>

    <!-- Intro animation: only the first time in a session (decided before the page paints) -->
    <script>
        (function () {
            try {
                if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
                if (sessionStorage.getItem("de-intro")) return;
                sessionStorage.setItem("de-intro", "1");
                document.documentElement.classList.add("de-intro");
            } catch (e) { }
        })();
    </script>

    @yield('css')

    <link rel="stylesheet" href="/lib/bootstrap/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="{{ av('/css/site.css') }}" />

    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">

    <link rel="icon" href="/favicon.ico?v=3" sizes="48x48" />
    <link rel="icon" type="image/png" sizes="192x192" href="/img/icons/icon-192.png?v=3" />
    <link rel="apple-touch-icon" href="/img/icons/icon-180.png?v=3" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@600;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <link href="/assets/lib/animate/animate.min.css" rel="stylesheet">

    <link href="/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">

    <link rel="stylesheet" href="{{ av('/css/theme.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/video-frame.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/motion.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/chat.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/de-ui.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/header.css') }}" />

    <style>
        html,
        body {
            overflow-x: hidden;
        }
    </style>

    <!-- Live updates (chat, calls, bookings): SignalR-compatible client over short polling -->
    <script src="{{ av('/js/signalr-poll.js') }}"></script>
</head>

<body>

    <!-- Intro screen (visible only with html.de-intro) -->
    <div class="de-splash" aria-hidden="true">
        <div class="de-splash__inner">
            <span class="de-splash__logo">@include('partials.brand-icon', ['site' => $site])</span>
            <span class="de-splash__name">{{ $site->SiteName }}</span>
            <span class="de-splash__bar"><span></span></span>
        </div>
    </div>

    @include('components.header')

    @yield('content')

    @include('components.footer')

    <button type="button" class="de-totop" aria-label="{{ t('layout.toTop') }}" title="{{ t('layout.toTop') }}">
        <svg class="de-totop__ring" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
            <circle class="track" cx="24" cy="24" r="22" />
            <circle class="bar" cx="24" cy="24" r="22" pathLength="100" />
        </svg>
        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
    </button>

    <!-- Live chat: floating button bottom right + panel. When the page has the chat already (Contact, Chat) the button goes to it. -->
    <button type="button" class="dc-launcher" title="{{ t('layout.chatTitle') }}" aria-label="{{ t('layout.chatOpen') }}"
            aria-expanded="false" {!! $inlineChat ? '' : 'aria-controls=dcDrawer' !!}>
        <i class="fa-solid fa-comment-dots dc-launcher__icon" aria-hidden="true"></i>
        <i class="fa-solid fa-xmark dc-launcher__icon dc-launcher__icon--close" aria-hidden="true"></i>
        <span class="dc-launcher__badge" hidden></span>
    </button>

    @if (!$inlineChat)
        <div class="dc-drawer" id="dcDrawer" aria-hidden="true">
            @include('partials.chat-widget', ['chatDrawer' => true])
        </div>
    @endif

    <script src="/lib/jquery/dist/jquery.min.js"></script>
    <script src="/lib/bootstrap/dist/js/bootstrap.bundle.min.js"></script>

    <script src="{{ av('/js/site.js') }}"></script>
    <script src="{{ av('/js/no-autocomplete.js') }}"></script>

    <script src="/assets/lib/wow/wow.min.js"></script>
    {{-- easing / waypoints / counterup / owl.carousel / moment / tempusdominus / flatpickr / bootstrap-icons
         götürüldü: saytda istifadə olunmurdu, amma hər səhifədə (telefonda da) ~350 KB yüklənirdi --}}

    <script src="{{ av('/assets/js/main.js') }}"></script>
    <script src="{{ av('/js/theme.js') }}"></script>
    <script src="{{ av('/js/header.js') }}"></script>
    <script src="{{ av('/js/chat-launcher.js') }}"></script>
    @include('partials.toasts')
    <script src="{{ av('/js/de-ui.js') }}"></script>
    <script src="{{ av('/js/video-frame.js') }}"></script>
    <script src="{{ av('/js/motion.js') }}"></script>

    @yield('js')

    @yield('scripts')

</body>
</html>
