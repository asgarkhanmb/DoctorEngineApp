@extends('admin.layout', ['title' => 'Videonu redaktə et'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Videonu redaktə et', 'sub' => 'Kateqoriya siyahısında yalnız boş kateqoriyalar və videonun öz kateqoriyası var.', 'backUrl' => '/Admin/SubService']])

<div class="adm-card" style="max-width:820px">
    <form action="/Admin/SubService/Edit" method="post" enctype="multipart/form-data" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}"  type="hidden" /><input id="ExistingVideo" name="ExistingVideo" value="{{ old('ExistingVideo', $Model->ExistingVideo ?? '') }}"  type="hidden" />
            {{ vsum() }}
            <div class="row g-3 mb-3">
                <div class="col-md-7">
                    <label for="Title" class="form-label">Başlıq</label>
                    <input id="Title" name="Title" value="{{ old('Title', $Model->Title ?? '') }}"  class="form-control" placeholder="Məs: Mühərrik diaqnostikası və təmiri" />
                    {{ ve('Title') }}
                </div>
                <div class="col-md-5">
                    <label for="CategoryId" class="form-label">Kateqoriya</label>
                    <select id="CategoryId" name="CategoryId"  class="form-select">
                        <option value="">— seçin —</option>
                        @foreach ($Categories as $c)
                            <option value="{{ $c->Id }}" @if ($c->Id == old("CategoryId", $Model->CategoryId)) selected @endif>{{ $c->Name }}</option>
                        @endforeach
                    </select>
                    {{ ve('CategoryId') }}
                </div>
            </div>
            <div class="mb-3">
                <label for="Description" class="form-label">Təsvir</label>
                <textarea id="Description" name="Description"  class="form-control" rows="3">{{ old('Description', $Model->Description ?? '') }}</textarea>
                {{ ve('Description') }}
            </div>
            @if (!blank($Model->ExistingVideo))
                <div class="mb-3">
                    <label class="form-label">Mövcud video</label>
                    @include('partials.video-frame', ['src' => '/uploads/subvideos/' . $Model->ExistingVideo, 'variant' => 'compact'])
                </div>
            @endif
            <div class="adm-upload">
                <div class="adm-upload__preview" id="videoPreview"><i class="fa-solid fa-film"></i></div>
                <div class="adm-upload__body">
                    <label for="VideoFile" class="form-label">Yeni video <small class="text-muted">(ixtiyari)</small></label>
                    <input id="VideoFile" name="VideoFile"  type="file" class="form-control" accept="video/mp4,video/webm,video/quicktime" data-preview="#videoPreview" />
                    <div class="form-text">MP4 tövsiyə olunur, maksimum 1 GB.</div>
                    {{ ve('VideoFile') }}
                </div>
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
            <a href="/Admin/SubService" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
