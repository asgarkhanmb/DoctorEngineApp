@extends('admin.layout', ['title' => 'Telefon bloku'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Telefon bloku', 'sub' => 'Rezervasiya səhifəsinin aşağısındakı “İndi zəng edin” bölməsi. Saytda birinci qeyd göstərilir.', 'primaryText' => 'Yeni blok', 'primaryUrl' => '/Admin/ContactPhone/Create']])

<div class="adm-card">
    @if ($Model == null || empty($Model))
        <div class="adm-empty"><i class="fa-solid fa-phone"></i><strong>Hələ blok yoxdur</strong>Əlavə etməsəniz, Rezervasiya səhifəsində zəng bölməsi göstərilməyəcək.</div>
    @else
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>Mətn</th><th>Telefon</th><th class="adm-actions-col"></th></tr></thead>
                <tbody>
                    @for ($i = 0; $i < count($Model); $i++)
                        @php $item = $Model[$i]; @endphp
                        <tr>
                            <td>
                                <div class="adm-cell-sub text-uppercase">{{ $item->Subtitle }}</div>
                                <div class="adm-cell-title">
                                    {{ $item->Title }}
                                    @if ($i == 0) <span class="adm-badge is-confirmed ms-1"><i class="fa-solid fa-eye"></i> Saytda</span> @endif
                                </div>
                                <div class="adm-clamp">{{ $item->Description }}</div>
                            </td>
                            <td class="text-nowrap"><a href="tel:{{ str_replace(' ', '', $item->PhoneNumber) }}">{{ $item->PhoneNumber }}</a></td>
                            <td class="adm-actions-col">
                                <div class="adm-actions">
                                    <a href="/Admin/ContactPhone/Edit/{{ $item->Id }}" class="adm-act" title="Redaktə et" aria-label="Redaktə et"><i class="fa-solid fa-pen"></i></a>
                                    @include('admin.partials._delete-button', ['action' => '/Admin/ContactPhone/Delete/' . $item->Id, 'confirm' => 'Bu telefon bloku silinsin?'])
                                </div>
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
