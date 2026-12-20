@extends('admin.layout', ['title' => 'Kateqoriyalar'])

@section('content')
@php
    $max = \App\Http\Controllers\Admin\CategoryController::MAX_COUNT;
    $full = count($Model) >= $max;   // limit dolubsa "Yeni kateqoriya" düyməsi gizlənir
    $subtitle = "Saytdakı xidmət kartları (" . count($Model) . "/$max). Hər kateqoriyanın bir videosu olur — videonu kateqoriyanın redaktə səhifəsindən əlavə edin və ya dəyişin.";
@endphp

@include('admin.partials._page-head', ['h' => ['title' => 'Kateqoriyalar', 'sub' => $subtitle, 'primaryText' => 'Yeni kateqoriya', 'primaryUrl' => $full ? null : '/Admin/Category/Create']])

@if ($full)
    <div class="alert alert-info d-flex align-items-center gap-2" role="status">
        <i class="fa-solid fa-circle-info"></i>
        <span>Maksimum {{ $max }} kateqoriyaya çatılıb. Yeni kateqoriya əlavə etmək üçün mövcud kateqoriyalardan birini silin.</span>
    </div>
@endif

<div class="adm-card">
    @if (empty($Model))
        <div class="adm-empty"><i class="fa-solid fa-layer-group"></i><strong>Hələ kateqoriya yoxdur</strong></div>
    @else
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th style="width:70px">İkon</th><th>Kateqoriya</th><th>Video</th><th class="adm-actions-col"></th></tr></thead>
                <tbody>
                    @foreach ($Model as $c)
                        @php $video = $c->SubServices[0] ?? null; @endphp
                        @php $extra = count($c->SubServices) - 1; @endphp
                        <tr>
                            <td>
                                @if (!blank($c->Icon))
                                    <img src="/uploads/categories/{{ $c->Icon }}" alt="" class="adm-thumb is-square is-contain" />
                                @endif
                            </td>
                            <td class="adm-cell-title">{{ $c->Name }}</td>
                            <td>
                                @if ($video == null)
                                    <a href="/Admin/Category/Edit/{{ $c->Id }}" class="adm-badge is-pending text-decoration-none"><i class="fa-solid fa-plus"></i> Video əlavə et</a>
                                @else
                                    <div class="d-flex align-items-center gap-3">
                                        @if (!blank($video->Video))
                                            @include('partials.video-frame', ['src' => '/uploads/subvideos/' . $video->Video, 'variant' => 'thumb'])
                                        @endif
                                        <div>
                                            <div class="adm-cell-title">{{ $video->Title }}</div>
                                            @if ($extra > 0)
                                                <span class="adm-badge is-rejected mt-1"><i class="fa-solid fa-triangle-exclamation"></i> +{{ $extra }} artıq video — düzəldin</span>
                                            @else
                                                <span class="adm-badge is-confirmed mt-1"><i class="fa-solid fa-check"></i> Saytda</span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </td>
                            <td class="adm-actions-col">
                                <div class="adm-actions">
                                    <a href="/Admin/Category/Edit/{{ $c->Id }}" class="adm-act" title="Redaktə et (ad, ikon, video)" aria-label="Redaktə et"><i class="fa-solid fa-pen"></i></a>
                                    @include('admin.partials._delete-button', ['action' => '/Admin/Category/Delete/' . $c->Id, 'confirm' => '“' . $c->Name . '” kateqoriyası silinsin? Videosu da silinəcək.'])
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
