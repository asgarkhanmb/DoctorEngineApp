@extends('admin.layout', ['title' => 'Yeni kateqoriya'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Yeni kateqoriya', 'backUrl' => '/Admin/Category']])

<div class="adm-card" style="max-width:820px">
    <form action="/Admin/Category/Create" method="post" enctype="multipart/form-data" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            {{ vsum() }}
            <div class="adm-form-section">
                <h3>Kateqoriya</h3>
                <div class="mb-3">
                    <label for="Name" class="form-label">Ad</label>
                    <input id="Name" name="Name" value="{{ old('Name', $Model->Name ?? '') }}"  class="form-control" placeholder="Məs: Yağ dəyişmə" />
                    {{ ve('Name') }}
                </div>
                @include('admin.category._icon-picker', ['selectedPreset' => old('PresetIcon', $Model->PresetIcon), 'existingIcon' => null, 'required' => true])
            </div>
            <div class="adm-form-section">
                <h3>Video <small class="text-muted text-lowercase">(hər kateqoriyada bir video)</small></h3>
                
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
                        <label for="VideoFile" class="form-label">Video faylı <small class="text-muted">(ixtiyari)</small></label>
                        <input id="VideoFile" name="VideoFile"  type="file" class="form-control" accept="video/mp4,video/webm,video/quicktime" data-preview="#videoPreview" />
                        <div class="form-text">MP4 tövsiyə olunur. Telefonla çəkilmiş (şaquli) videolar da kəsilmədən göstərilir.</div>
                        {{ ve('VideoFile') }}
                    </div>
                </div>
            </div>
            <p class="form-text mb-0"><i class="fa-solid fa-circle-info me-1"></i> Videonu indi və ya sonra — kateqoriyanı redaktə edərək əlavə edə bilərsiniz.</p>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Əlavə et</button>
            <a href="/Admin/Category" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
