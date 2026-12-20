@extends('admin.layout', ['title' => 'Kateqoriya videoları'])

@section('content')
@php $hasFree = $HasFreeCategory ?? true; @endphp
@include('admin.partials._page-head', ['h' => ['title' => 'Kateqoriya videoları', 'sub' => 'Hər kateqoriyada bir video göstərilir. Videonu kateqoriyanın öz səhifəsindən də dəyişə bilərsiniz.', 'primaryText' => 'Boş kateqoriyaya video', 'primaryUrl' => $hasFree ? '/Admin/SubService/Create' : null]])

@if (!$hasFree)
    <div class="alert alert-info d-flex align-items-center gap-2" role="status">
        <i class="fa-solid fa-circle-info"></i>
        <span>Bütün kateqoriyaların videosu var. Yeni video əlavə etmək üçün əvvəlcə mövcud videolardan birini silin və ya yeni kateqoriya yaradın.</span>
    </div>
@endif

<div class="adm-card">
    @if (empty($Model))
        <div class="adm-empty"><i class="fa-solid fa-film"></i><strong>Hələ video yoxdur</strong>Kateqoriyanı redaktə edərək ona video əlavə edin.</div>
    @else
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th style="width:70px">Video</th><th>Başlıq</th><th>Kateqoriya</th><th>Saytda</th><th class="adm-actions-col"></th></tr></thead>
                <tbody>
                    @foreach ($Model as $s)
                        <tr>
                            <td>
                                @if (!blank($s->Video))
                                    @include('partials.video-frame', ['src' => '/uploads/subvideos/' . $s->Video, 'variant' => 'thumb'])
                                @endif
                            </td>
                            <td>
                                <div class="adm-cell-title">{{ $s->Title }}</div>
                                <div class="adm-clamp">{{ $s->Description }}</div>
                            </td>
                            <td><a href="/Admin/Category/Edit/{{ $s->CategoryId }}" class="adm-badge is-neutral text-decoration-none">{{ $s->CategoryName }}</a></td>
                            <td>
                                @if ($s->IsExtra)
                                    <a href="/Admin/Category/Edit/{{ $s->CategoryId }}" class="adm-badge is-rejected text-decoration-none" title="Bu kateqoriyada başqa video göstərilir — köçürün və ya silin">
                                        <i class="fa-solid fa-eye-slash"></i> Görünmür — artıq video
                                    </a>
                                @else
                                    <span class="adm-badge is-confirmed"><i class="fa-solid fa-check"></i> Göstərilir</span>
                                @endif
                            </td>
                            <td class="adm-actions-col">
                                <div class="adm-actions">
                                    <a href="/Admin/SubService/Edit/{{ $s->Id }}" class="adm-act" title="Redaktə et" aria-label="Redaktə et"><i class="fa-solid fa-pen"></i></a>
                                    @include('admin.partials._delete-button', ['action' => '/Admin/SubService/Delete/' . $s->Id, 'confirm' => '“' . $s->Title . '” videosu silinsin?'])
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
