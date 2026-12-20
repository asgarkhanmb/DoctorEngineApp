@extends('admin.layout', ['title' => 'Yeni video'])

@section('content')
@php $freeCategories = $Categories; @endphp

@include('admin.partials._page-head', ['h' => ['title' => 'Boş kateqoriyaya video', 'sub' => 'Yalnız videosu olmayan kateqoriyalar göstərilir.', 'backUrl' => '/Admin/SubService']])

@if (empty($freeCategories))
    <div class="adm-card" style="max-width:820px"><div class="adm-empty"><i class="fa-solid fa-circle-check"></i><strong>Bütün kateqoriyaların videosu var</strong>Mövcud videonu dəyişmək üçün <a href="/Admin/Category">kateqoriyanı redaktə edin</a>, ya da <a href="/Admin/Category/Create">yeni kateqoriya yaradın</a>.</div></div>
@else
<div class="adm-card" style="max-width:820px">
    <form action="/Admin/SubService/Create" method="post" enctype="multipart/form-data" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            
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
                        @foreach ($freeCategories as $c)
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
            
            <div class="adm-upload">
                <div class="adm-upload__preview" id="videoPreview"><i class="fa-solid fa-film"></i></div>
                <div class="adm-upload__body">
                    <label for="VideoFile" class="form-label">Video *</label>
                    <input id="VideoFile" name="VideoFile"  type="file" class="form-control" accept="video/mp4,video/webm,video/quicktime" data-preview="#videoPreview" />
                    <div class="form-text">MP4 tövsiyə olunur, maksimum 1 GB.</div>
                    {{ ve('VideoFile') }}
                </div>
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Əlavə et</button>
            <a href="/Admin/SubService" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endif

@endsection
