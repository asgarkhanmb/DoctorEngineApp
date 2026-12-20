{{-- Login / Register / Password pages --}}
@php $site = site(); $lang = \App\Support\L::lang(); $authReturn = request()->getRequestUri(); @endphp
<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#0B2154" />
    <meta name="robots" content="noindex" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ t($title ?? '') }} — {{ $site->SiteName }}</title>
    <script src="/Language/Js?lang={{ $lang }}&v={{ \App\Support\L::jsVersion() }}"></script>

    <link rel="icon" href="/favicon.ico?v=3" sizes="48x48" /><link rel="apple-touch-icon" href="/img/icons/icon-180.png?v=3" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@600;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ av('/css/auth.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/de-ui.css') }}" />
</head>
<body>
    <div class="auth-shell">
        <aside class="auth-aside" aria-hidden="true">
            <a href="/" class="auth-brand auth-brand--light" tabindex="-1">
                <span class="auth-brand__icon">@include('partials.brand-icon', ['site' => $site])</span>
                {{ $site->SiteName }}
            </a>
            <div class="auth-aside__content">
                <span class="auth-aside__eyebrow">{{ t('Mühərrik təmiri mərkəzi') }}</span>
                <h2>{{ t('Mühərrikiniz') }}<br />{{ t('etibarlı əllərdə.') }}</h2>
                <p>{{ t('Hesabınızla usta ilə canlı yazışın, şəkil və video göndərin, rezervasiyalarınızı rahat idarə edin.') }}</p>
                <ul class="auth-perks">
                    <li><i class="fa-regular fa-comments"></i><span><strong>{{ t('Canlı usta çatı') }}</strong>{{ t('Suallarınıza real vaxtda cavab') }}</span></li>
                    <li><i class="fa-regular fa-images"></i><span><strong>{{ t('Şəkil və video') }}</strong>{{ t('Problemi göstərin — daha dəqiq diaqnoz') }}</span></li>
                    <li><i class="fa-regular fa-calendar-check"></i><span><strong>{{ t('Onlayn rezervasiya') }}</strong>{{ t('Növbə gözləmədən xidmət') }}</span></li>
                </ul>
            </div>
            <small class="auth-aside__foot">© {{ date('Y') }} {{ $site->SiteName }}</small>
        </aside>

        <main class="auth-main">
            <div class="auth-top">
                <a href="/" class="auth-brand auth-brand--mobile">
                    <span class="auth-brand__icon">@include('partials.brand-icon', ['site' => $site])</span>
                    <span class="auth-brand__name">{{ $site->SiteName }}</span>
                </a>
                <a href="/" class="auth-back" aria-label="{{ t('Ana səhifəyə qayıt') }}">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span class="auth-back__text">{{ t('Ana səhifə') }}</span>
                </a>
                <details class="auth-lang">
                    <summary aria-label="{{ t('lang.label') }}"><i class="fa-solid fa-globe" aria-hidden="true"></i> {{ strtoupper($lang) }}</summary>
                    <div class="auth-lang__menu">
                        @foreach (\App\Support\L::LANGUAGES as $code => $name)
                            <a href="/Language/Set?{{ http_build_query(['lang' => $code, 'returnUrl' => $authReturn]) }}"
                               class="{{ $code === $lang ? 'is-active' : '' }}" lang="{{ $code }}" hreflang="{{ $code }}"
                               @if ($code === $lang) aria-current="true" @endif><b>{{ strtoupper($code) }}</b> {{ $name }}</a>
                        @endforeach
                    </div>
                </details>
            </div>

            <div class="auth-card">
                @yield('content')
            </div>
        </main>
    </div>

    <script src="/lib/jquery/dist/jquery.min.js"></script>
    <script src="{{ av('/js/auth.js') }}"></script>
    @include('partials.toasts')
    <script src="{{ av('/js/de-ui.js') }}"></script>
    <script src="{{ av('/js/no-autocomplete.js') }}"></script>
    @yield('scripts')
</body>
</html>
