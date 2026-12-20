{{-- Video / audio call (WebRTC) — separate page without the layout. public/js/call.js --}}
@php
    $lang = (string)request()->query('lang');
    if (!\App\Support\L::isSupported($lang)) $lang = \App\Support\L::lang();
    $u = me();
    $callConfig = [
        'iceServers' => $ice,
        'isAuthenticated' => $u !== null,
        'currentUser' => $u->UserName ?? null,
        'loginUrl' => '/Account/Login?returnUrl=' . rawurlencode(request()->getRequestUri()),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="theme-color" content="#0b141a" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ t('Zəng') }} · DoctorEngine</title>
    <link rel="icon" href="/favicon.ico?v=3" sizes="48x48" />
    <link rel="icon" type="image/png" sizes="192x192" href="/img/icons/icon-192.png?v=3" />
    <link rel="apple-touch-icon" href="/img/icons/icon-180.png?v=3" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <link rel="stylesheet" href="{{ av('/css/call.css') }}" />
    <script src="/Language/Js?lang={{ $lang }}&v={{ \App\Support\L::jsVersion() }}"></script>
</head>
<body>
    <main class="dc-call" data-state="init">
        <section class="dc-call__grid" aria-live="polite"></section>

        <div class="dc-call__center">
            <div class="dc-call__avatar"><i class="fa-solid fa-user"></i></div>
            <h1 class="dc-call__title"></h1>
            <p class="dc-call__status">{{ t('Qoşulur…') }}</p>
        </div>

        <video class="dc-call__self" autoplay playsinline muted></video>

        <header class="dc-call__top">
            <span class="dc-call__lock"><i class="fa-solid fa-lock"></i> {{ t('Birbaşa bağlantı') }}</span>
            <span class="dc-call__timer" hidden>0:00</span>
        </header>

        <footer class="dc-call__bar">
            <button type="button" class="dc-call__btn" data-act="camera" title="{{ t('Kamera') }}" aria-label="{{ t('Kamera') }}"><i class="fa-solid fa-video"></i></button>
            <button type="button" class="dc-call__btn" data-act="flip" title="{{ t('Kameranı çevir') }}" aria-label="{{ t('Kameranı çevir') }}" hidden><i class="fa-solid fa-camera-rotate"></i></button>
            <button type="button" class="dc-call__btn" data-act="mic" title="{{ t('Mikrofon') }}" aria-label="{{ t('Mikrofon') }}"><i class="fa-solid fa-microphone"></i></button>
            <button type="button" class="dc-call__btn is-end" data-act="end" title="{{ t('Zəngi bitir') }}" aria-label="{{ t('Zəngi bitir') }}"><i class="fa-solid fa-phone-slash"></i></button>
        </footer>
    </main>

    <script id="dcCallConfig" type="application/json">{!! json_attr($callConfig) !!}</script>
    <script src="{{ av('/js/signalr-poll.js') }}"></script>
    <script src="{{ av('/js/call.js') }}"></script>
</body>
</html>
