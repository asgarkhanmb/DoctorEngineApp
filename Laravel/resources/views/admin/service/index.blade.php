@extends('admin.layout', ['title' => 'Rezervasiya xidmətləri'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Rezervasiya xidmətləri', 'sub' => 'Saytdakı rezervasiya formunda “Xidmət seçin” siyahısında göstərilən xidmətlər.', 'primaryText' => 'Yeni xidmət', 'primaryUrl' => '/Admin/Service/Create']])

<div class="adm-card">
    @if (empty($Model))
        <div class="adm-empty"><i class="fa-solid fa-screwdriver-wrench"></i><strong>Hələ xidmət yoxdur</strong>Xidmət olmadan müştərilər rezervasiya edə bilməz.</div>
    @else
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Xidmət</th><th class="adm-actions-col"></th></tr></thead>
                <tbody>
                    @foreach ($Model as $s)
                        <tr>
                            <td class="adm-cell-title">{{ $s->Name }}</td>
                            <td class="adm-actions-col">
                                <div class="adm-actions">
                                    <a href="/Admin/Service/Edit/{{ $s->Id }}" class="adm-act" title="Redaktə et" aria-label="Redaktə et"><i class="fa-solid fa-pen"></i></a>
                                    @include('admin.partials._delete-button', ['action' => '/Admin/Service/Delete/' . $s->Id, 'confirm' => '“' . $s->Name . '” xidməti silinsin?'])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
