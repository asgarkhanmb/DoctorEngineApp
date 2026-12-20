@extends('admin.layout', ['title' => 'Zəmanətlər'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Zəmanətlər', 'sub' => 'Müştərilərə verilən zəmanət sənədləri — PDF kimi çap edilə bilər.', 'primaryText' => 'Yeni zəmanət', 'primaryUrl' => '/Admin/Warranty/Create']])

<div class="adm-card">
    <div class="adm-card__head">
        <span class="text-muted">Cəmi: {{ count($Model) }}</span>
        <div class="adm-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" class="form-control form-control-sm" data-table-search="#wTable" placeholder="Müştəri, avtomobil…" />
        </div>
    </div>
    @if (empty($Model))
        <div class="adm-empty"><i class="fa-solid fa-shield-halved"></i><strong>Hələ zəmanət sənədi yoxdur</strong></div>
    @else
        <div class="adm-table-wrap">
            <table class="adm-table" id="wTable">
                <thead><tr><th>Müştəri</th><th>Avtomobil</th><th>Tarix</th><th class="adm-actions-col"></th></tr></thead>
                <tbody>
                    @foreach ($Model as $item)
                        <tr data-row>
                            <td class="adm-cell-title"><a href="/Admin/Warranty/Detail/{{ $item->Id }}" class="text-reset">{{ $item->CustomerFullName }}</a></td>
                            <td>{{ $item->VehicleModel }} <span class="adm-cell-sub">({{ $item->VehicleYear }})</span></td>
                            <td class="adm-cell-sub text-nowrap">{{ fmt($item->CreatedDate, 'd.m.Y') }}</td>
                            <td class="adm-actions-col">
                                <div class="adm-actions">
                                    <a href="/Admin/Warranty/Detail/{{ $item->Id }}" class="adm-act" title="Bax" aria-label="Bax"><i class="fa-regular fa-eye"></i></a>
                                    <a href="/Admin/Warranty/Print/{{ $item->Id }}" class="adm-act" title="PDF" aria-label="PDF" target="_blank"><i class="fa-regular fa-file-pdf"></i></a>
                                    @include('admin.partials._delete-button', ['action' => '/Admin/Warranty/Delete/' . $item->Id, 'confirm' => $item->CustomerFullName . ' — zəmanət silinsin?'])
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
