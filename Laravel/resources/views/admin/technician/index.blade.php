@extends('admin.layout', ['title' => 'Ustalar'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Ustalar', 'sub' => 'Ana səhifə və Haqqımızda səhifəsindəki “Mütəxəssislərimiz” bölməsi.', 'primaryText' => 'Yeni usta', 'primaryUrl' => '/Admin/Technician/Create']])

@if (empty($Model))
    <div class="adm-card"><div class="adm-empty"><i class="fa-solid fa-user-gear"></i><strong>Hələ usta əlavə olunmayıb</strong></div></div>
@else
    <div class="row g-4">
        @foreach ($Model as $t)
            <div class="col-sm-6 col-lg-4 col-xxl-3">
                <div class="adm-card h-100 overflow-hidden">
                    <img src="/uploads/technicians/{{ $t->Image }}" alt="{{ $t->FullName }}" class="w-100" style="height:220px;object-fit:cover;background:#eef1f6" loading="lazy" />
                    <div class="adm-card__body">
                        <div class="adm-cell-title fs-6">{{ $t->FullName }}</div>
                        <div class="adm-cell-sub mb-3">{{ $t->Position }}</div>
                        <div class="d-flex align-items-center gap-2">
                            @if (!blank($t->FacebookUrl)) <a href="{{ $t->FacebookUrl }}" target="_blank" rel="noopener" class="adm-act" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a> @endif
                            @if (!blank($t->InstagramUrl)) <a href="{{ $t->InstagramUrl }}" target="_blank" rel="noopener" class="adm-act" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a> @endif
                            @if (!blank($t->TiktokUrl)) <a href="{{ $t->TiktokUrl }}" target="_blank" rel="noopener" class="adm-act" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a> @endif
                            <div class="adm-actions ms-auto">
                                <a href="/Admin/Technician/Edit/{{ $t->Id }}" class="adm-act" title="Redaktə et" aria-label="Redaktə et"><i class="fa-solid fa-pen"></i></a>
                                @include('admin.partials._delete-button', ['action' => '/Admin/Technician/Delete/' . $t->Id, 'confirm' => $t->FullName . ' silinsin?'])
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
