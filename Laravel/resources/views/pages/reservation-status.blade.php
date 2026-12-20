@extends('layouts.app', ['title' => 'Rezervasiya statusu'])
@php
    [$pillCls, $pillIcon, $pillText] = match ($item['status']) {
        'Confirmed' => ['is-confirmed', 'fa-solid fa-check', t('Təsdiqləndi')],
        'Rejected' => ['is-rejected', 'fa-solid fa-xmark', t('Rədd edildi')],
        default => ['is-pending', 'fa-regular fa-hourglass-half', t('Gözləyir')],
    };
@endphp

@section('css')
    <link rel="stylesheet" href="{{ av('/css/booking.css') }}" />
@endsection

@section('content')
@include('partials.page-header', ['h' => 'Rezervasiya statusu', 'sub' => 'Rezervasiyanızın vəziyyəti burada canlı yenilənir.'])

<div class="bk-status-page">
    <div class="container">
        <div class="bk-status" data-bk-status data-code="{{ $item['code'] }}" data-status="{{ $item['status'] }}" data-reason="{{ $item['reason'] }}">
            <span data-bk-status-pill>
                <span class="bk-pill {{ $pillCls }}"><i class="{{ $pillIcon }}"></i> {{ $pillText }}</span>
            </span>

            <h2>{{ $item['service'] }}</h2>
            <div class="bk-status__meta">
                <span><i class="fa-regular fa-calendar"></i> {{ $item['date'] }}</span>
                <span><i class="fa-regular fa-clock"></i> {{ $item['time'] }}</span>
            </div>

            <div data-bk-status-tracker></div>

            <div class="bk-live" data-on-text="{{ t('Canlı: status real vaxtda yenilənir') }}">
                <span class="bk-live__dot" aria-hidden="true"></span>
                <span data-bk-live-text>{{ t('Canlı bağlantı qurulur…') }}</span>
            </div>

            <div class="bk-status__actions">
                <a href="/Reservation" class="bk-btn bk-btn--ghost"><i class="fa-solid fa-plus"></i> {{ t('Yeni rezervasiya') }}</a>
                <a href="/Contact#chat" class="bk-btn bk-btn--primary"><i class="fa-regular fa-comments"></i> {{ t('Usta ilə çat') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    <script src="{{ av('/js/booking.js') }}"></script>
@endsection
