@extends('admin.layout', ['title' => 'Rezervasiyalar'])

@section('content')
@php
    $items = $Model;
    usort($items, fn ($a, $b) => [(int)($b->Status === 'Pending'), $b->DateTime] <=> [(int)($a->Status === 'Pending'), $a->DateTime]);
    $cnt = fn ($st) => count(array_filter($items, fn ($r) => $r->Status === $st));
    $pending = $cnt('Pending'); $confirmed = $cnt('Confirmed'); $rejected = $cnt('Rejected');
    $wa = fn (?string $n) => str_replace(['+', ' ', '-'], '', (string)$n);
    $waText = fn ($r) => match ($r->Status) {
        'Confirmed' => "Salam, {$r->FullName}! {$r->ServiceName} üzrə " . fmt($r->DateTime, 'd.m.Y H:i') . " tarixli rezervasiyanız təsdiqləndi. DoctorEngine.Az",
        'Rejected' => "Salam, {$r->FullName}! Təəssüf ki, " . fmt($r->DateTime, 'd.m.Y H:i') . " tarixli rezervasiyanız təsdiqlənmədi. Səbəb: {$r->RejectionReason}",
        default => "Salam, {$r->FullName}! {$r->ServiceName} üzrə rezervasiyanızla bağlı yazırıq.",
    };
@endphp

@include('admin.partials._page-head', ['h' => ['title' => 'Rezervasiyalar', 'sub' => 'Müştərilərin onlayn rezervasiyaları — təsdiqləyin, rədd edin və ya WhatsApp ilə yazın. Yeni rezervasiyalar səhifə yenilənmədən burada görünür.']])

{{--  Canlı cədvəl üçün (wwwroot/js/admin-live.js): yeni sətirlərdəki formalar bu token və ünvanlardan istifadə edir  --}}
<div id="resLive" hidden
     data-confirm-url="/Admin/Reservation/Confirm"
     data-reject-url="/Admin/Reservation/Reject"
     data-delete-url="/Admin/Reservation/Delete">{{ af() }}</div>

<div class="adm-card">
    <div class="adm-card__head flex-wrap">
        <div class="btn-group btn-group-sm" role="group" data-status-filter="#resTable" aria-label="Statusa görə filtr">
            <button type="button" class="btn btn-light active" data-status="all">Hamısı <span class="text-muted" data-count="all">{{ count($items) }}</span></button>
            <button type="button" class="btn btn-light" data-status="Pending">Gözləyir <span class="text-muted" data-count="Pending">{{ $pending }}</span></button>
            <button type="button" class="btn btn-light" data-status="Confirmed">Təsdiqləndi <span class="text-muted" data-count="Confirmed">{{ $confirmed }}</span></button>
            <button type="button" class="btn btn-light" data-status="Rejected">Rədd edildi <span class="text-muted" data-count="Rejected">{{ $rejected }}</span></button>
        </div>
        <div class="adm-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" class="form-control form-control-sm" data-table-search="#resTable" placeholder="Ad, telefon, xidmət…" />
        </div>
    </div>

    @if (empty($items))
        <div class="adm-empty"><i class="fa-regular fa-calendar"></i><strong>Hələ rezervasiya yoxdur</strong>Saytdan gələn rezervasiyalar burada görünəcək.</div>
    @else
        <div class="adm-table-wrap">
            <table class="adm-table" id="resTable">
                <thead>
                    <tr>
                        <th>Müştəri</th>
                        <th>Xidmət</th>
                        <th>Tarix</th>
                        <th>Qeyd</th>
                        <th>Status</th>
                        <th class="adm-actions-col"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $r)
                        <tr data-row data-status="{{ $r->Status }}" data-id="{{ $r->Id }}">
                            <td>
                                <div class="adm-cell-title">{{ $r->FullName }}</div>
                                <div class="adm-cell-sub"><a href="tel:{{ str_replace(' ', '', $r->Phone) }}" class="text-reset">{{ $r->Phone }}</a></div>
                            </td>
                            <td>{{ $r->ServiceName }}</td>
                            <td class="text-nowrap">
                                <div class="adm-cell-title">{{ fmt($r->DateTime, 'd.m.Y') }}</div>
                                <div class="adm-cell-sub">{{ fmt($r->DateTime, 'H:i') }}</div>
                            </td>
                            <td><div class="adm-clamp" title="{{ $r->Note }}">{{ blank($r->Note) ? '—' : $r->Note }}</div></td>
                            <td>
                                @include('admin.partials._reservation-status', ['status' => $r->Status])
                                @if ($r->Status == 'Rejected' && !blank($r->RejectionReason))
                                    <div class="adm-cell-sub mt-1 adm-clamp" title="{{ $r->RejectionReason }}">{{ $r->RejectionReason }}</div>
                                @endif
                            </td>
                            <td class="adm-actions-col">
                                <div class="adm-actions">
                                    <a class="adm-act is-primary" href="/My#admin/repair/{{ $r->Id }}" title="Təmir mərhələsi" aria-label="Təmir mərhələsi"><i class="fa-solid fa-screwdriver-wrench"></i></a>
                                    @if (!blank($r->WhatsApp))
                                        <a class="adm-act is-success" href="https://wa.me/{{ $wa($r->WhatsApp) }}?text={{ rawurlencode($waText($r)) }}" target="_blank" rel="noopener" title="WhatsApp ilə yaz" aria-label="WhatsApp ilə yaz"><i class="fa-brands fa-whatsapp"></i></a>
                                    @endif
                                    @if ($r->Status == 'Pending')
                                        <form action="/Admin/Reservation/Confirm/{{ $r->Id }}" method="post">
{{ af() }}
                                            <button type="submit" class="adm-act is-success" title="Təsdiqlə" aria-label="Təsdiqlə"><i class="fa-solid fa-check"></i></button>
                                        </form>
                                        <a href="/Admin/Reservation/Reject/{{ $r->Id }}" class="adm-act" title="Rədd et" aria-label="Rədd et"><i class="fa-solid fa-ban"></i></a>
                                    @endif
                                    @include('admin.partials._delete-button', ['action' => '/Admin/Reservation/Delete/' . $r->Id, 'confirm' => $r->FullName . ' — rezervasiya silinsin?'])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr data-search-empty hidden><td colspan="6"><div class="adm-empty"><i class="fa-solid fa-magnifying-glass"></i>Nəticə tapılmadı</div></td></tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
