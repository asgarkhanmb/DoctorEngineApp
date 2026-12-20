@extends('admin.layout', ['title' => 'Zəmanət'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => $Model->CustomerFullName, 'sub' => $Model->VehicleModel . ' (' . $Model->VehicleYear . ') · ' . fmt($Model->CreatedDate, 'd.m.Y'), 'backUrl' => '/Admin/Warranty']])

<div class="adm-card" style="max-width:900px">
    <div class="adm-card__body">
        <dl class="adm-dl mb-4">
            <dt>Müştəri</dt><dd>{{ $Model->CustomerFullName }}</dd>
            <dt>Avtomobil</dt><dd>{{ $Model->VehicleModel }}</dd>
            <dt>Buraxılış ili</dt><dd>{{ $Model->VehicleYear }}</dd>
            <dt>Tarix</dt><dd>{{ fmt($Model->CreatedDate, 'd.m.Y') }}</dd>
        </dl>

        <h3 class="h6 text-muted text-uppercase mb-2">Zəmanətli detallar</h3>
        <div class="adm-table-wrap mb-4 border rounded-3">
            <table class="adm-table">
                <thead><tr><th>Detal</th><th class="is-num">Müddət</th><th class="is-num">Bitmə tarixi</th></tr></thead>
                <tbody>
                    @foreach ($Model->Items ?? [] as $item)
                        <tr>
                            <td>{{ $item->PartName }}</td>
                            <td class="is-num">{{ $item->WarrantyMonth }} ay</td>
                            <td class="is-num">{{ \App\Services\WarrantyCards::expiresAt($Model, $item)->format('d.m.Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if (!blank($Model->Terms))
            <h3 class="h6 text-muted text-uppercase mb-2">Şərtlər</h3>
            <div class="adm-message-body">{{ $Model->Terms }}</div>
        @endif
    </div>
    <div class="adm-form-actions">
        <a href="/Admin/Warranty/Print/{{ $Model->Id }}" class="btn btn-primary" target="_blank"><i class="fa-regular fa-file-pdf"></i> PDF yüklə</a>
        <form action="/Admin/Warranty/Delete/{{ $Model->Id }}" method="post" class="ms-auto">
{{ af() }}
            <button type="submit" class="btn btn-light text-danger" data-confirm="Zəmanət sənədi silinsin?"><i class="fa-regular fa-trash-can"></i> Sil</button>
        </form>
    </div>
</div>
@endsection
