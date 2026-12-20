@extends('admin.layout', ['title' => 'Üstünlüklər'])

@section('content')
@php $canCreate = $Model == null || count($Model) < 3; @endphp

@include('admin.partials._page-head', ['h' => ['title' => 'Üstünlüklər', 'sub' => 'Ana səhifədə, Haqqımızda və Rezervasiya səhifələrində göstərilən 3 kart (məs: “Keyfiyyətli Xidmət”).', 'primaryText' => 'Yeni kart', 'primaryUrl' => $canCreate ? '/Admin/Inform/Create' : null]])

<div class="adm-card">
    @if ($Model == null || empty($Model))
        <div class="adm-empty"><i class="fa-regular fa-star"></i><strong>Hələ kart yoxdur</strong>Saytda 3 kart göstərilir — birincisini əlavə edin.</div>
    @else
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th style="width:70px">İkon</th><th>Başlıq</th><th>Təsvir</th><th class="adm-actions-col"></th></tr></thead>
                <tbody>
                    @foreach ($Model as $item)
                        <tr>
                            <td>@if (\App\Support\InformIcons::isFa($item->Icon))
                                    <span class="adm-thumb is-square adm-thumb--icon"><i class="{{ \App\Support\InformIcons::cls($item->Icon) }}"></i></span>
                                @else
                                    <img src="{{ $item->Icon }}" alt="" class="adm-thumb is-square is-contain" />
                                @endif</td>
                            <td class="adm-cell-title">{{ $item->Title }}</td>
                            <td><div class="adm-clamp">{{ $item->Description }}</div></td>
                            <td class="adm-actions-col">
                                <div class="adm-actions">
                                    <a href="/Admin/Inform/Edit/{{ $item->Id }}" class="adm-act" title="Redaktə et" aria-label="Redaktə et"><i class="fa-solid fa-pen"></i></a>
                                    @if (count($Model) > 1)
                                        @include('admin.partials._delete-button', ['action' => '/Admin/Inform/Delete/' . $item->Id, 'confirm' => '“' . $item->Title . '” kartı silinsin?'])
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (!$canCreate)
            <div class="px-4 py-3 border-top text-muted small"><i class="fa-solid fa-circle-info me-1"></i> Maksimum 3 kart ola bilər — yenisini əlavə etmək üçün birini silin və ya redaktə edin.</div>
        @endif
    @endif
</div>
@endsection
