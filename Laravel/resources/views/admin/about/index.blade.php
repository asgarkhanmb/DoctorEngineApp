@extends('admin.layout', ['title' => 'Haqqımızda'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Haqqımızda', 'sub' => 'Ana səhifədə və Haqqımızda səhifəsində göstərilən başlıq, mətn və video. Saytda birinci qeyd istifadə olunur.', 'primaryText' => 'Yeni qeyd', 'primaryUrl' => '/Admin/About/Create']])

@if (empty($Model))
    <div class="adm-card"><div class="adm-empty"><i class="fa-regular fa-address-card"></i><strong>Hələ məlumat yoxdur</strong>Haqqımızda bölməsi üçün başlıq, mətn və video əlavə edin.</div></div>
@else
    <div class="row g-4">
        @for ($i = 0; $i < count($Model); $i++)
            @php $a = $Model[$i]; @endphp
            <div class="col-xl-6">
                <div class="adm-card h-100">
                    @if (!blank($a->VideoPath))
                        <div class="p-3 pb-0">@include('partials.video-frame', ['src' => $a->VideoPath, 'variant' => 'compact'])</div>
                    @endif
                    <div class="adm-card__body">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h3 class="h5 mb-0">{{ blank($a->Title) ? '(başlıqsız)' : $a->Title }}</h3>
                            @if ($i == 0) <span class="adm-badge is-confirmed"><i class="fa-solid fa-eye"></i> Saytda</span> @endif
                        </div>
                        <p class="adm-clamp mb-3" style="max-width:none">{{ $a->Description }}</p>
                        <div class="adm-actions">
                            <a href="/Admin/About/Edit/{{ $a->Id }}" class="btn btn-light btn-sm"><i class="fa-solid fa-pen"></i> Redaktə et</a>
                            @include('admin.partials._delete-button', ['action' => '/Admin/About/Delete/' . $a->Id, 'confirm' => 'Bu qeyd və videosu silinsin?'])
                        </div>
                    </div>
                </div>
            </div>
        @endfor
    </div>
@endif
@endsection
