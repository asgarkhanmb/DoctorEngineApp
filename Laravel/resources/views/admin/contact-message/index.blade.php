@extends('admin.layout', ['title' => 'Əlaqə mesajları'])

@section('content')
@php $items = $Model; @endphp

@include('admin.partials._page-head', ['h' => ['title' => 'Əlaqə mesajları', 'sub' => 'Saytdakı əlaqə formundan göndərilən mesajlar.']])

<div class="adm-card">
    <div class="adm-card__head">
        <span class="text-muted">Cəmi: {{ count($items) }}</span>
        <div class="adm-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" class="form-control form-control-sm" data-table-search="#msgTable" placeholder="Ad, email, mövzu…" />
        </div>
    </div>

    @if (empty($items))
        <div class="adm-empty"><i class="fa-regular fa-envelope-open"></i><strong>Hələ mesaj yoxdur</strong></div>
    @else
        <div class="adm-table-wrap">
            <table class="adm-table" id="msgTable">
                <thead>
                    <tr><th>Göndərən</th><th>Mövzu</th><th>Tarix</th><th class="adm-actions-col"></th></tr>
                </thead>
                <tbody>
                    @foreach ($items as $m)
                        <tr data-row>
                            <td>
                                <div class="adm-cell-title">{{ $m->FullName }}</div>
                                <div class="adm-cell-sub">{{ $m->Email }}</div>
                            </td>
                            <td>
                                <a href="/Admin/ContactMessage/Detail/{{ $m->Id }}" class="adm-cell-title text-reset">{{ $m->Subject }}</a>
                                <div class="adm-clamp">{{ $m->Message }}</div>
                            </td>
                            <td class="text-nowrap adm-cell-sub">{{ fmt($m->CreatedDate, 'd.m.Y H:i') }}</td>
                            <td class="adm-actions-col">
                                <div class="adm-actions">
                                    <a href="/Admin/ContactMessage/Detail/{{ $m->Id }}" class="adm-act" title="Bax" aria-label="Bax"><i class="fa-regular fa-eye"></i></a>
                                    <a href="mailto:{{ $m->Email }}?subject={{ Uri->EscapeDataString('Re: ' + $m->Subject) }}" class="adm-act" title="Email ilə cavab ver" aria-label="Cavab ver"><i class="fa-solid fa-reply"></i></a>
                                    @include('admin.partials._delete-button', ['action' => '/Admin/ContactMessage/Delete/' . $m->Id, 'confirm' => 'Mesaj silinsin?'])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr data-search-empty hidden><td colspan="4"><div class="adm-empty"><i class="fa-solid fa-magnifying-glass"></i>Nəticə tapılmadı</div></td></tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
