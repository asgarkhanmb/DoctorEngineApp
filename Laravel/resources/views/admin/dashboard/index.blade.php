@extends('admin.layout', ['title' => 'İdarə paneli'])

@section('content')
@php
    $hour = (int)(new DateTime(now_az()))->format("G");
    $greeting = $hour < 12 ? "Sabahınız xeyir" : ($hour < 18 ? "Günortanız xeyir" : "Axşamınız xeyir");
    $months = ["yan", "fev", "mar", "apr", "may", "iyn", "iyl", "avq", "sen", "okt", "noy", "dek"];
@endphp

<div class="adm-page-head">
    <div>
        <h1>{{ $greeting }}, {{ me()->UserName ?? "" }} 👋</h1>
        <p>Saytın vəziyyəti bir baxışda.</p>
    </div>
    <div class="adm-page-head__actions">
        <a href="/Admin/Reservation" class="btn btn-primary"><i class="fa-regular fa-calendar-check"></i> Rezervasiyalar</a>
    </div>
</div>

<!-- Statistika -->
<div class="adm-stats">
    <a href="/Admin/Reservation" class="adm-card adm-stat">
        <span class="adm-stat__icon is-amber"><i class="fa-regular fa-hourglass-half"></i></span>
        <span>
            <span class="adm-stat__label">Gözləyən rezervasiya</span>
            <span class="adm-stat__value d-block">{{ $Model->PendingReservations }}</span>
            <span class="adm-stat__hint">təsdiq gözləyir</span>
        </span>
    </a>
    <a href="/Admin/Reservation" class="adm-card adm-stat">
        <span class="adm-stat__icon"><i class="fa-regular fa-calendar-day"></i></span>
        <span>
            <span class="adm-stat__label">Bu günkü rezervasiya</span>
            <span class="adm-stat__value d-block">{{ $Model->TodayReservations }}</span>
            <span class="adm-stat__hint">cəmi: {{ $Model->TotalReservations }}</span>
        </span>
    </a>
    <a href="/Admin/ContactMessage" class="adm-card adm-stat">
        <span class="adm-stat__icon is-navy"><i class="fa-regular fa-envelope"></i></span>
        <span>
            <span class="adm-stat__label">Əlaqə mesajı (7 gün)</span>
            <span class="adm-stat__value d-block">{{ $Model->MessagesLast7Days }}</span>
            <span class="adm-stat__hint">cəmi: {{ $Model->TotalMessages }}</span>
        </span>
    </a>
    <a href="/Chat" target="_blank" rel="noopener" class="adm-card adm-stat">
        <span class="adm-stat__icon is-green"><i class="fa-regular fa-comments"></i></span>
        <span>
            <span class="adm-stat__label">Çat mesajı (bu gün)</span>
            <span class="adm-stat__value d-block">{{ $Model->ChatMessagesToday }}</span>
            <span class="adm-stat__hint">istifadəçi: {{ $Model->Users }} · zəmanət: {{ $Model->Warranties }}</span>
        </span>
    </a>
</div>

<div class="row g-4">

    <!-- Yaxın rezervasiyalar -->
    <div class="col-xl-7">
        <div class="adm-card h-100">
            <div class="adm-card__head">
                <h2>Yaxın rezervasiyalar</h2>
                <a href="/Admin/Reservation" class="small">Hamısı <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
            @if (empty($Model->UpcomingReservations))
                <div class="adm-empty"><i class="fa-regular fa-calendar"></i><strong>Yaxın rezervasiya yoxdur</strong>Yeni rezervasiyalar burada görünəcək.</div>
            @else
                <ul class="adm-list">
                    @foreach ($Model->UpcomingReservations as $r)
                        <li>
                            <span class="adm-date"><b>{{ (int)fmt($r->DateTime, "j") }}</b><small>{{ $months[(int)fmt($r->DateTime, "n") - 1] }}</small></span>
                            <div class="adm-list__main">
                                <div class="adm-list__title">{{ $r->FullName }}</div>
                                <div class="adm-list__sub">{{ $r->ServiceName }} · {{ fmt($r->DateTime, 'H:i') }} · {{ $r->Phone }}</div>
                            </div>
                            @include('admin.partials._reservation-status', ['status' => $r->Status])
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <!-- Son mesajlar -->
    <div class="col-xl-5">
        <div class="adm-card">
            <div class="adm-card__head">
                <h2>Son əlaqə mesajları</h2>
                <a href="/Admin/ContactMessage" class="small">Hamısı <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
            @if (empty($Model->LatestMessages))
                <div class="adm-empty"><i class="fa-regular fa-envelope-open"></i><strong>Mesaj yoxdur</strong></div>
            @else
                <ul class="adm-list">
                    @foreach ($Model->LatestMessages as $m)
                        <li>
                            <span class="adm-list__icon"><i class="fa-regular fa-envelope"></i></span>
                            <a href="/Admin/ContactMessage/Detail/{{ $m->Id }}" class="adm-list__main" style="color:inherit">
                                <div class="adm-list__title">{{ $m->Subject }}</div>
                                <div class="adm-list__sub">{{ $m->FullName }} · {{ $m->Email }}</div>
                            </a>
                            <span class="adm-list__meta">{{ fmt($m->CreatedDate, 'd.m H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="adm-card">
            <div class="adm-card__head">
                <h2>Canlı çat</h2>
                <a href="/Chat" target="_blank" rel="noopener" class="small">Çatı aç <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a>
            </div>
            @if (empty($Model->LatestChat))
                <div class="adm-empty"><i class="fa-regular fa-comments"></i><strong>Hələ mesaj yoxdur</strong></div>
            @else
                <ul class="adm-list">
                    @foreach ($Model->LatestChat as $c)
                        <li>
                            <span class="adm-list__icon">
                                @if ($c->SenderIsAdmin) <i class="fa-solid fa-wrench"></i> @else {{ mb_strtoupper(mb_substr($c->UserName, 0, 1)) }} @endif
                            </span>
                            <div class="adm-list__main">
                                <div class="adm-list__title">
                                    {{ $c->UserName }}
                                    @if ($c->SenderIsAdmin) <span class="adm-badge is-admin ms-1">Usta</span> @endif
                                </div>
                                <div class="adm-list__sub">
                                    @switch($c->AttachmentType)
                                        @case('image') <i class="fa-regular fa-image me-1"></i> @break
                                        @case('video') <i class="fa-solid fa-film me-1"></i> @break
                                        @case('audio') <i class="fa-solid fa-microphone me-1"></i> @break
                                    @endswitch
                                    {{ $c->Message ?? (['image' => 'Şəkil', 'video' => 'Video', 'audio' => 'Səs mesajı'][$c->AttachmentType] ?? 'Mesaj') }}
                                </div>
                            </div>
                            <span class="adm-list__meta">{{ fmt($c->CreatedDate, 'd.m H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection
