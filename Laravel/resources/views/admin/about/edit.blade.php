@extends('admin.layout', ['title' => 'Haqqımızda — redaktə'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Redaktə et', 'backUrl' => '/Admin/About']])

<div class="adm-card" style="max-width:820px">
    <form action="/Admin/About/Edit" method="post" enctype="multipart/form-data" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}"  type="hidden" /><input id="CurrentVideo" name="CurrentVideo" value="{{ old('CurrentVideo', $Model->CurrentVideo ?? '') }}"  type="hidden" />
            {{ vsum() }}

            <div class="mb-3">
                <label for="Title" class="form-label">Başlıq</label>
                <input id="Title" name="Title" value="{{ old('Title', $Model->Title ?? '') }}"  class="form-control" maxlength="200" placeholder="Məs: DoctorEngine Avtomobil Baxımı üçün ən yaxşı məkandır" />
                {{ ve('Title') }}
            </div>

            <div class="mb-3">
                <label for="Description" class="form-label">Mətn</label>
                <textarea id="Description" name="Description"  class="form-control" rows="4">{{ old('Description', $Model->Description ?? '') }}</textarea>
                {{ ve('Description') }}
            </div>

            @if (!blank($Model->CurrentVideo))
                <div class="mb-3">
                    <label class="form-label">Mövcud video</label>
                    @include('partials.video-frame', ['src' => $Model->CurrentVideo, 'variant' => 'compact'])
                </div>
            @endif

            <div class="adm-upload">
                <div class="adm-upload__preview" id="videoPreview"><i class="fa-solid fa-film"></i></div>
                <div class="adm-upload__body">
                    <label for="VideoFile" class="form-label">Yeni video <small class="text-muted">(ixtiyari — mövcudu əvəz edir)</small></label>
                    <input id="VideoFile" name="VideoFile"  type="file" class="form-control" accept="video/mp4,video/webm,video/quicktime" data-preview="#videoPreview" />
                    <div class="form-text">MP4 tövsiyə olunur, maksimum 1 GB.</div>
                    {{ ve('VideoFile') }}
                </div>
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
            <a href="/Admin/About" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
