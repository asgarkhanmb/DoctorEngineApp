@php
    $me = me();
    $isAuthenticated = $me !== null;
    $isAdmin = is_admin();
    $userName = $me->UserName ?? '';
    $initial = $userName !== '' ? mb_substr($userName, 0, 1) : '?';
    $avatar = $me->ProfileImage ?? null;
    $returnUrl = request()->getRequestUri();
    $site = site();
    $contact = contact();
    $phone = $contact->Phone ?? null;
    $lang = \App\Support\L::lang();
    $services = \Illuminate\Support\Facades\DB::table('ServiceCategories')->orderBy('Id')->limit(8)->get(['Id', 'Name', 'Icon'])
        ->map(function ($c) { $c->Count = \Illuminate\Support\Facades\DB::table('SubServices')->where('CategoryId', $c->Id)->count(); return $c; });
    // motion.js writes the live status with these texts ({0} — time / minutes)
    $statusI18n = json_attr([
        'openSoon' => t('status.openSoon'), 'openUntil' => t('status.openUntil'), 'opensToday' => t('status.opensToday'),
        'opensTomorrow' => t('status.opensTomorrow'), 'opensNext' => t('status.opensNext'), 'closed' => t('status.closed'),
    ]);
    $brandName = $site->SiteName ?? '';
    $engineIdx = mb_strpos($brandName, 'Engine');
    $serviceIcon = fn ($icon) => empty($icon) ? '' : '/uploads/categories/' . $icon;
    $whatsapp = \App\Support\Site::whatsapp();
@endphp

@php ob_start(); @endphp
<a href="/" class="de-brand" aria-label="{{ $brandName }}">
    <span class="de-brand__mark">@include('partials.brand-icon', ['site' => $site])</span>
    @if ($engineIdx !== false)
        <span class="de-brand__name"><b>{{ mb_substr($brandName, 0, $engineIdx) }}</b><i class="de-brand__eng">Engine</i>{{ mb_substr($brandName, $engineIdx + 6) }}</span>
    @else
        <span class="de-brand__name">{{ $brandName }}</span>
    @endif
</a>
@php $brand = ob_get_clean(); @endphp

<!-- Live info bar: work status (Baku time, refreshed every minute), hours, language, phone -->
    <div class="de-topbar" data-de-hours data-weekdays="{{ $contact->Weekdays ?? '' }}" data-weekend="{{ $contact->Weekend ?? '' }}" data-i18n="{{ $statusI18n }}">
        <div class="de-topbar__inner">
            <span class="de-status" data-de-status hidden>
                <span class="de-status__dot" aria-hidden="true"></span>
                <span class="de-status__text" aria-live="polite"></span>
            </span>
            @if (trim($contact->Weekdays ?? '') !== '')
                <span class="de-topbar__item d-none d-lg-inline-flex">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    {{ t('topbar.weekdays') }}: {{ $contact->Weekdays }} @if (trim($contact->Weekend ?? '') !== '') <span>· {{ t('topbar.weekend') }}: {{ $contact->Weekend }}</span> @endif
                </span>
            @endif
            <span class="de-topbar__right">
                <a href="/Assistant" class="de-topbar__item d-none d-lg-inline-flex">
                    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> {{ t('topbar.askAi') }}
                </a>

                <!-- Language: az / en / ru / tr -->
                <span class="dropdown de-lang">
                    <button type="button" class="de-topbar__item de-lang__btn" data-bs-toggle="dropdown" aria-expanded="false"
                            aria-label="{{ t('lang.label') }}: {{ \App\Support\L::LANGUAGES[$lang] }}">
                        <i class="fa-solid fa-globe" aria-hidden="true"></i>
                        <span>{{ strtoupper($lang) }}</span>
                        <i class="fa-solid fa-chevron-down de-lang__caret" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end de-lang__menu">
                        @foreach (\App\Support\L::LANGUAGES as $code => $name)
                            <li>
                                <a class="dropdown-item {{ $code === $lang ? 'active' : '' }}" lang="{{ $code }}" hreflang="{{ $code }}"
                                   @if ($code === $lang) aria-current="true" @endif
                                   href="/Language/Set?lang={{ $code }}&returnUrl={{ rawurlencode($returnUrl) }}">
                                    <span class="de-lang__code">{{ strtoupper($code) }}</span> {{ $name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </span>
                @if (trim((string)$phone) !== '')
                    <a href="tel:{{ str_replace(' ', '', $phone) }}" class="de-topbar__item">
                        <i class="fa-solid fa-phone" aria-hidden="true"></i> {{ $phone }}
                    </a>
                @endif
            </span>
        </div>
    </div>

<!-- Header (baypos.az style): dark bar → floating "pill" on scroll; reading line; sliding light in the menu -->
<header class="s-header de-hd" id="siteHeader">
    <div class="de-hd__wrap">
        <i class="de-hd__prog" aria-hidden="true"></i>
        {!! $brand !!}

        <nav class="de-nav" aria-label="{{ t('nav.main') }}">
            <a href="/" class="{{ act('Home') }}" {!! aria_cur('Home') !!}>{{ t('nav.home') }}</a>
            <a href="/About" class="{{ act('About') }}" {!! aria_cur('About') !!}>{{ t('nav.about') }}</a>
            @if ($services->count() > 0)
                <div class="de-nav-dd {{ act('Service') }}">
                    <a href="/Service" class="de-dd-btn" aria-haspopup="true" {!! aria_cur('Service') !!}>
                        {{ t('nav.services') }} <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </a>
                    <div class="de-dd-panel">
                        @foreach ($services as $s)
                            @php $icon = $serviceIcon($s->Icon); @endphp
                            <a class="de-dd-item" href="/Service#cat-{{ $s->Id }}">
                                <span class="de-dd-item__ic">
                                    @if ($icon !== '') <img src="{{ $icon }}" alt="" width="22" height="22" />
                                    @else <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> @endif
                                </span>
                                <span><b>{{ t($s->Name) }}</b><small>{{ t('nav.servicesCount', $s->Count) }}</small></span>
                            </a>
                        @endforeach
                        <a class="de-dd-all" href="/Service">
                            {{ t('footer.allServices') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            @else
                <a href="/Service" class="{{ act('Service') }}" {!! aria_cur('Service') !!}>{{ t('nav.services') }}</a>
            @endif
            <a href="/My#reels">{{ t('Videolar') }}</a>
            <a href="/Contact" class="{{ act('Contact', 'Chat') }}" {!! aria_cur('Contact', 'Chat') !!}>{{ t('nav.contact') }}</a>
            <a href="/Assistant" class="de-nav-ai {{ act('Assistant') }}" {!! aria_cur('Assistant') !!}><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> {{ t('nav.ai') }}</a>
        </nav>

        <div class="de-hd__actions">
            @if ($isAuthenticated)
                <div class="dropdown de-user">
                    <button type="button" class="de-user-toggle" id="userDropdown" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
                        @if (!empty($avatar))
                            <img class="de-avatar" src="/uploads/avatars/{{ $avatar }}" alt="" aria-hidden="true" />
                        @else
                            <span class="de-avatar" aria-hidden="true">{{ $initial }}</span>
                        @endif
                        <span class="de-user-name">{{ $userName }}</span>
                        <i class="fa-solid fa-chevron-down de-user-caret" aria-hidden="true"></i>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li class="de-dropdown-head">
                            <strong>{{ $userName }}</strong>
                            <small>{{ $isAdmin ? t('user.admin') : t('user.user') }}</small>
                        </li>
                        <li><hr class="dropdown-divider" /></li>
                        @foreach (\App\Support\UserMenu::items($isAdmin) as $mi)
                            @if ($mi === null)
                                <li><hr class="dropdown-divider" /></li>
                            @else
                                <li><a class="dropdown-item" href="{{ $mi[0] }}"><i class="{{ $mi[1] }}"></i> {{ t($mi[2]) }}</a></li>
                            @endif
                        @endforeach
                        <li><hr class="dropdown-divider" /></li>
                        <li>
                            <form method="post" action="/Account/Logout">
                                {{ af() }}
                                <button type="submit" class="dropdown-item is-danger"><i class="fa-solid fa-arrow-right-from-bracket"></i> {{ t('user.logout') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a href="/Account/Login?returnUrl={{ rawurlencode($returnUrl) }}" class="de-btn de-btn--glass de-hide-sm">
                    <i class="fa-regular fa-user" aria-hidden="true"></i><span>{{ t('user.login') }}</span>
                </a>
            @endif
            <a href="/Reservation" class="de-btn de-btn--primary {{ act('Reservation') }}" aria-label="{{ t('nav.reservation') }}">
                <span>{{ t('nav.reservation') }}</span> <i class="fa-solid fa-arrow-right de-btn__arrow" aria-hidden="true"></i>
            </a>
            <button class="de-nav-toggle" type="button" aria-label="{{ t('nav.toggle') }}" aria-controls="deMobileNav" aria-expanded="false" data-open-nav>
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</header>

<!-- Mobile menu: panel from the right -->
<div class="de-mnav" id="deMobileNav" aria-hidden="true">
    <div class="de-mnav__panel" role="dialog" aria-modal="true" aria-label="{{ t('nav.main') }}">
        <div class="de-mnav__head">
            {!! $brand !!}
            <button class="de-nav-toggle is-light" type="button" data-close-nav aria-label="{{ t('nav.close') }}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <nav class="de-mnav__links">
            <a href="/" class="{{ act('Home') }}">{{ t('nav.home') }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            <a href="/About" class="{{ act('About') }}">{{ t('nav.about') }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            <a href="/Service" class="{{ act('Service') }}">{{ t('nav.services') }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            @if ($services->count() > 0)
                <div class="de-mnav__sub">
                    @foreach ($services as $s)
                        @php $icon = $serviceIcon($s->Icon); @endphp
                        <a href="/Service#cat-{{ $s->Id }}">
                            @if ($icon !== '') <img src="{{ $icon }}" alt="" width="18" height="18" />
                            @else <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> @endif
                            <span>{{ t($s->Name) }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
            <a href="/My#reels">{{ t('Videolar') }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            <a href="/Reservation" class="{{ act('Reservation') }}">{{ t('nav.reservation') }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            <a href="/Contact" class="{{ act('Contact', 'Chat') }}">{{ t('nav.contact') }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            <a href="/Assistant" class="{{ act('Assistant') }}">{{ t('nav.ai') }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
        </nav>
        <div class="de-mnav__actions">
            <a href="/Reservation" class="de-btn de-btn--primary de-btn--lg">{{ t('user.book') }}</a>
            @if ($isAuthenticated)
                {{-- the same menu as under the user's name (App\Support\UserMenu) --}}
                <div class="de-mnav__user">
                    <div class="de-mnav__user-head"><strong>{{ $userName }}</strong><small>{{ $isAdmin ? t('user.admin') : t('user.user') }}</small></div>
                    @foreach (\App\Support\UserMenu::items($isAdmin) as $mi)
                        @if ($mi !== null && $mi[0] !== '/Reservation')
                            <a href="{{ $mi[0] }}"><i class="{{ $mi[1] }}" aria-hidden="true"></i><span>{{ t($mi[2]) }}</span></a>
                        @endif
                    @endforeach
                </div>
                <form method="post" action="/Account/Logout" class="d-grid">
                    {{ af() }}
                    <button type="submit" class="de-btn de-btn--ghost de-btn--lg de-mnav__logout"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>{{ t('user.logout') }}</span></button>
                </form>
            @else
                <a href="/Account/Login?returnUrl={{ rawurlencode($returnUrl) }}" class="de-btn de-btn--ghost de-btn--lg"><i class="fa-regular fa-user" aria-hidden="true"></i><span>{{ t('user.login') }}</span></a>
            @endif
            @if (trim((string)$phone) !== '')
                <a href="tel:{{ str_replace(' ', '', $phone) }}" class="de-btn de-btn--ghost de-btn--lg"><i class="fa-solid fa-phone" aria-hidden="true"></i><span>{{ $phone }}</span></a>
            @endif
        </div>
    </div>
</div>

<!-- WhatsApp floating button — outside <header> (the header's transform animation moved the fixed button off screen) -->
@if ($whatsapp)
    <a href="https://wa.me/{{ $whatsapp->PhoneNumber }}?text={{ rawurlencode($whatsapp->Message ?? '') }}"
       class="whatsapp-btn"
       target="_blank"
       rel="noopener"
       aria-label="{{ t('wa.aria') }}">
        <i class="fa-brands fa-whatsapp"></i>
    </a>
@endif
