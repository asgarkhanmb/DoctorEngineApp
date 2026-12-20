@extends('admin.layout', ['title' => 'Kateqoriyanı redaktə et'])

@section('content')
@php $returnUrl = '/Admin/Category/Edit/' . $Model->Id; @endphp

@include('admin.partials._page-head', ['h' => ['title' => $Model->Name, 'sub' => 'Kateqoriyanın adı, ikonu və videosu.', 'backUrl' => '/Admin/Category']])

<div class="adm-card" style="max-width:820px">
    <form action="/Admin/Category/Edit" method="post" enctype="multipart/form-data" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}"  type="hidden" />
            {{ vsum() }}
            <div class="adm-form-section">
                <h3>Kateqoriya</h3>
                <div class="mb-3">
                    <label for="Name" class="form-label">Ad</label>
                    <input id="Name" name="Name" value="{{ old('Name', $Model->Name ?? '') }}"  class="form-control" placeholder="Məs: Yağ dəyişmə" />
                    {{ ve('Name') }}
                </div>
                @include('admin.category._icon-picker', ['selectedPreset' => old('PresetIcon', $Model->PresetIcon), 'existingIcon' => $Model->ExistingIcon, 'required' => false])
            </div>
            <div class="adm-form-section">
                <h3>Video <small class="text-muted text-lowercase">(hər kateqoriyada bir video)</small></h3>
                @if (!blank($Model->ExistingVideo))
                    <div class="d-flex gap-3 align-items-start mb-3 p-3 rounded-3" style="background:#f8f9fc">
                        <div style="width:240px;flex-shrink:0">@include('partials.video-frame', ['src' => '/uploads/subvideos/' . $Model->ExistingVideo, 'variant' => 'compact'])</div>
                        <div>
                            <div class="adm-cell-title mb-1">Mövcud video</div>
                            <div class="form-text mt-0 mb-2">Yeni video seçsəniz bu əvəz olunacaq. Başlıq və təsviri aşağıda dəyişə bilərsiniz.</div>
                            <label class="form-check mb-0">
                                <input id="RemoveVideo" name="RemoveVideo" value="true" {{ old('RemoveVideo', $Model->RemoveVideo ?? '') ? "checked" : "" }}  type="checkbox" class="form-check-input" />
                                <span class="form-check-label text-danger">Videonu sil (kateqoriya “Tezliklə” kimi görünəcək)</span>
                            </label>
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning py-2 px-3 small mb-3"><i class="fa-solid fa-circle-info me-1"></i> Bu kateqoriyanın hələ videosu yoxdur — saytda “Tezliklə” kimi görünür. Aşağıdan əlavə edin.</div>
                @endif
                <div class="mb-3">
                    <label for="VideoTitle" class="form-label">Başlıq</label>
                    <input id="VideoTitle" name="VideoTitle" value="{{ old('VideoTitle', $Model->VideoTitle ?? '') }}"  class="form-control" maxlength="150" placeholder="Məs: Mühərrik diaqnostikası və təmiri" />
                    {{ ve('VideoTitle') }}
                </div>
                <div class="mb-3">
                    <label for="VideoDescription" class="form-label">Təsvir</label>
                    <textarea id="VideoDescription" name="VideoDescription"  class="form-control" rows="3" maxlength="1000" placeholder="Bu xidmətdə nə edilir — 1–2 cümlə">{{ old('VideoDescription', $Model->VideoDescription ?? '') }}</textarea>
                    {{ ve('VideoDescription') }}
                </div>
                <div class="adm-upload">
                    <div class="adm-upload__preview" id="videoPreview"><i class="fa-solid fa-film"></i></div>
                    <div class="adm-upload__body">
                        <label for="VideoFile" class="form-label">{{ $Model->ExistingVideo == null ? 'Video faylı' : 'Videonu dəyiş' }} <small class="text-muted">(ixtiyari)</small></label>
                        <input id="VideoFile" name="VideoFile"  type="file" class="form-control" accept="video/mp4,video/webm,video/quicktime" data-preview="#videoPreview" />
                        <div class="form-text">MP4 tövsiyə olunur. Telefonla çəkilmiş (şaquli) videolar da kəsilmədən göstərilir.</div>
                        {{ ve('VideoFile') }}
                    </div>
                </div>
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
            <a href="/Admin/Category" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@if (!empty($Model->ExtraVideos))
    <div class="adm-card mt-4" style="max-width:820px;border-color:#f3c2c7">
        <div class="adm-card__head">
            <h2><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Bu kateqoriyada artıq video var</h2>
        </div>
        <div class="adm-card__body">
            <p class="form-text mt-0">Hər kateqoriyada bir video göstərilir. Aşağıdakılar saytda <b>görünmür</b> — onları boş kateqoriyaya köçürün və ya silin.</p>
            @foreach ($Model->ExtraVideos as $x)
                <div class="d-flex flex-wrap align-items-center gap-3 py-3 border-top">
                    @if (!blank($x->Video))
                        @include('partials.video-frame', ['src' => '/uploads/subvideos/' . $x->Video, 'variant' => 'thumb'])
                    @endif
                    <div class="adm-cell-title flex-grow-1">{{ $x->Title }}</div>

                    @if (!empty($Model->EmptyCategories))
                        <form action="/Admin/SubService/Move" method="post" class="d-flex gap-2 align-items-center">
{{ af() }}
                            <input type="hidden" name="id" value="{{ $x->Id }}" />
                            <input type="hidden" name="returnUrl" value="{{ $returnUrl }}" />
                            <select name="categoryId" class="form-select form-select-sm" style="min-width:200px" aria-label="Köçürüləcək kateqoriya">
                                @foreach ($Model->EmptyCategories as $opt)
                                    <option value="{{ $opt->Id }}">{{ $opt->Name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-light btn-sm text-nowrap"><i class="fa-solid fa-arrow-right-arrow-left"></i> Köçür</button>
                        </form>
                    @endif
                    <form action="/Admin/SubService/Delete/{{ $x->Id }}" method="post">
{{ af() }}
                        <input type="hidden" name="returnUrl" value="{{ $returnUrl }}" />
                        <button type="submit" class="btn btn-light btn-sm text-danger" data-confirm="“{{ $x->Title }}” videosu silinsin?"><i class="fa-regular fa-trash-can"></i> Sil</button>
                    </form>
                </div>
            @endforeach
            @if (empty($Model->EmptyCategories))
                <p class="form-text mb-0">Köçürmək üçün boş kateqoriya yoxdur — <a href="/Admin/Category/Create">yeni kateqoriya yaradın</a> və ya videonu silin.</p>
            @endif
        </div>
    </div>
@endif

@endsection
