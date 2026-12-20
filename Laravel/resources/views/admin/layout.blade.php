@php
    $site = site();
    $controller = strtolower(request()->segment(2) ?? 'dashboard');
    $userName = \App\Support\Me::user()->UserName ?? 'Admin';
    $pendingReservations = DB::table('Reservations')->where('Status', 'Pending')->count();
    $weekAgo = (new DateTime(now_az()))->setTime(0, 0)->modify('-7 day')->format('Y-m-d H:i:s');
    $newMessages = DB::table('ContactMessages')->where('CreatedDate', '>=', $weekAgo)->count();
    $active = fn (string ...$names) => in_array($controller, array_map('strtolower', $names), true) ? 'is-active' : '';
@endphp
<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="theme-color" content="#0B2154" />
    <meta name="request-verification-token" content="{{ csrf_token() }}" />
    <title>{{ $title ?? '' }} — Admin | {{ $site->SiteName }}</title>

    <link rel="icon" href="/favicon.ico?v=3" sizes="48x48" />
    <link rel="icon" type="image/png" sizes="192x192" href="/img/icons/icon-192.png?v=3" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@600;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/lib/bootstrap/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/v4-shims.min.css">
    <link rel="stylesheet" href="{{ av('/css/admin.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/video-frame.css') }}" />
    @yield('styles')
</head>
<body class="adm">

    <!-- ================= SOL MENYU ================= -->
    <aside class="adm-sidebar" id="admSidebar" aria-label="Admin menyusu">
        <a href="/Admin/Dashboard" class="adm-brand">
            <span class="adm-brand__icon">@include('partials.brand-icon', ['site' => $site])</span>
            <span>
                {{ $site->SiteName }}
                <small>İdarəetmə paneli</small>
            </span>
        </a>

        <nav class="adm-nav">
            <div class="adm-nav__label">Ümumi</div>
            <a href="/Admin/Dashboard" class="adm-nav__link {{ $active('Dashboard') }}">
                <i class="fa-solid fa-gauge-high"></i> İdarə paneli
            </a>
            <a href="/Admin/Reservation" class="adm-nav__link {{ $active('Reservation') }}" data-res-link>
                <i class="fa-regular fa-calendar-check"></i> Rezervasiyalar
                <span class="adm-nav__badge" title="Gözləyən rezervasiyalar" data-res-badge @if ($pendingReservations <= 0) hidden @endif>{{ $pendingReservations }}</span>
            </a>
            <a href="/Admin/ContactMessage" class="adm-nav__link {{ $active('ContactMessage') }}">
                <i class="fa-regular fa-envelope"></i> Əlaqə mesajları
                @if ($newMessages > 0)
                    <span class="adm-nav__badge is-muted" title="Son 7 gündə">{{ $newMessages }}</span>
                @endif
            </a>
            <a href="/Chat" class="adm-nav__link" target="_blank" rel="noopener">
                <i class="fa-regular fa-comments"></i> Canlı çat <i class="fa-solid fa-arrow-up-right-from-square adm-nav__ext"></i>
            </a>
            <a href="/Admin/Warranty" class="adm-nav__link {{ $active('Warranty') }}">
                <i class="fa-solid fa-shield-halved"></i> Zəmanətlər
            </a>
            <a href="/My#admin/reviews" class="adm-nav__link"><i class="fa-regular fa-star"></i> Rəylər</a>
            <a href="/My#reels" class="adm-nav__link"><i class="fa-solid fa-clapperboard"></i> Videolar (Reels)</a>
            <a href="/My#scan" class="adm-nav__link"><i class="fa-solid fa-qrcode"></i> QR skan</a>

            <div class="adm-nav__label">Sayt məzmunu</div>
            <a href="/Admin/Slider" class="adm-nav__link {{ $active('Slider') }}"><i class="fa-regular fa-images"></i> Slayder</a>
            <a href="/Admin/Inform" class="adm-nav__link {{ $active('Inform') }}"><i class="fa-regular fa-star"></i> Üstünlüklər</a>
            <a href="/Admin/About" class="adm-nav__link {{ $active('About') }}"><i class="fa-regular fa-address-card"></i> Haqqımızda</a>
            <a href="/Admin/Category" class="adm-nav__link {{ $active('Category') }}"><i class="fa-solid fa-layer-group"></i> Kateqoriyalar</a>
            <a href="/Admin/SubService" class="adm-nav__link {{ $active('SubService') }}"><i class="fa-solid fa-film"></i> Kateqoriya videoları</a>
            <a href="/Admin/Service" class="adm-nav__link {{ $active('Service') }}"><i class="fa-solid fa-screwdriver-wrench"></i> Rezervasiya xidmətləri</a>
            <a href="/Admin/Technician" class="adm-nav__link {{ $active('Technician') }}"><i class="fa-solid fa-user-gear"></i> Ustalar</a>

            <div class="adm-nav__label">Əlaqə ayarları</div>
            <a href="/Admin/Contact/Edit" class="adm-nav__link {{ $active('Contact') }}"><i class="fa-solid fa-address-book"></i> Əlaqə məlumatları</a>
            <a href="/Admin/ContactPhone" class="adm-nav__link {{ $active('ContactPhone') }}"><i class="fa-solid fa-phone"></i> Telefon bloku</a>
            <a href="/Admin/Map" class="adm-nav__link {{ $active('Map') }}"><i class="fa-solid fa-map-location-dot"></i> Xəritə</a>
            <a href="/Admin/WhatsApp" class="adm-nav__link {{ $active('WhatsApp') }}"><i class="fa-brands fa-whatsapp"></i> WhatsApp düyməsi</a>

            <div class="adm-nav__label">Sistem</div>
            <a href="/Admin/SiteSetting" class="adm-nav__link {{ $active('SiteSetting') }}"><i class="fa-solid fa-sliders"></i> Sayt ayarları</a>
            <a href="/Admin/User" class="adm-nav__link {{ $active('User') }}"><i class="fa-solid fa-users"></i> İstifadəçilər</a>
        </nav>

        <a href="/" class="adm-sidebar__site" target="_blank" rel="noopener">
            <i class="fa-solid fa-globe"></i> Sayta bax
        </a>
    </aside>

    <div class="adm-backdrop" data-adm-close></div>

    <!-- ================= ƏSAS HİSSƏ ================= -->
    <div class="adm-main">
        <header class="adm-topbar">
            <button type="button" class="adm-icon-btn adm-menu-btn" data-adm-toggle aria-label="Menyunu aç" aria-controls="admSidebar">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="adm-topbar__title">{{ $title ?? '' }}</div>

            <div class="adm-topbar__right">
                <a href="/" target="_blank" rel="noopener" class="btn btn-light btn-sm d-none d-md-inline-flex align-items-center gap-2">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Sayt
                </a>

                <div class="dropdown">
                    <button class="adm-user" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="adm-user__avatar">{{ mb_strtoupper(mb_substr($userName, 0, 1)) }}</span>
                        <span class="adm-user__name d-none d-sm-inline">{{ $userName }}</span>
                        <i class="fa-solid fa-chevron-down small text-muted"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="px-3 py-2">
                            <strong class="d-block">{{ $userName }}</strong>
                            <small class="text-muted">Administrator</small>
                        </li>
                        <li><hr class="dropdown-divider" /></li>
                        <li><a class="dropdown-item" href="/"><i class="fa-solid fa-house me-2"></i> Ana səhifə</a></li>
                        {{-- the same menu as on the site (App\Support\UserMenu) --}}
                        @foreach (\App\Support\UserMenu::items(true) as $mi)
                            @if ($mi === null)
                                <li><hr class="dropdown-divider" /></li>
                            @elseif ($mi[0] !== '/Admin')
                                <li><a class="dropdown-item" href="{{ $mi[0] }}"><i class="{{ $mi[1] }} me-2 fa-fw"></i> {{ t($mi[2]) }}</a></li>
                            @endif
                        @endforeach
                        <li><hr class="dropdown-divider" /></li>
                        <li>
                            <form action="/Account/Logout" method="post">
                                {{ af() }}
                                <button type="submit" class="dropdown-item text-danger"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Çıxış</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="adm-content">
            @yield('content')
        </main>
    </div>

    <!-- ================= BİLDİRİŞLƏR ================= -->
    <div class="adm-toasts" aria-live="polite">
        @if (session('Success'))
            <div class="adm-toast is-success" role="status"><i class="fa-solid fa-circle-check"></i><span>{{ session('Success') }}</span><button type="button" aria-label="Bağla" data-toast-close>&times;</button></div>
        @endif
        @if (session('Error'))
            <div class="adm-toast is-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><span>{{ session('Error') }}</span><button type="button" aria-label="Bağla" data-toast-close>&times;</button></div>
        @endif
    </div>

    <!-- ================= TƏSDİQ PƏNCƏRƏSİ ================= -->
    <div class="modal fade" id="admConfirm" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content adm-confirm">
                <div class="adm-confirm__icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <h5 class="adm-confirm__title">Əminsiniz?</h5>
                <p class="adm-confirm__text">Bu əməliyyat geri qaytarıla bilməz.</p>
                <div class="adm-confirm__actions">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Ləğv et</button>
                    <button type="button" class="btn btn-danger" data-confirm-ok>Bəli, sil</button>
                </div>
            </div>
        </div>
    </div>

    <script src="/lib/jquery/dist/jquery.min.js"></script>
    <script src="/lib/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ av('/js/admin.js') }}"></script>
    <script src="{{ av('/js/no-autocomplete.js') }}"></script>
    <script src="{{ av('/js/video-frame.js') }}"></script>
    {{-- Live reservation notifications (polling instead of SignalR) — on every admin page --}}
    <script src="{{ av('/js/signalr-poll.js') }}"></script>
    <script src="{{ av('/js/admin-live.js') }}"></script>
    @yield('scripts')
</body>
</html>
