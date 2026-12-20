@extends('admin.layout', ['title' => 'Kartı redaktə et'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Kartı redaktə et', 'backUrl' => '/Admin/Inform']])

<div class="adm-card" style="max-width:720px">
    <form action="/Admin/Inform/Edit" method="post" enctype="multipart/form-data" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}"  type="hidden" /><input id="CurrentIcon" name="CurrentIcon" value="{{ old('CurrentIcon', $Model->CurrentIcon ?? '') }}"  type="hidden" />
            {{ vsum() }}

            @include('admin.inform._icon-picker', ['current' => $Model->CurrentIcon ?? null])

            <div class="mb-3">
                <label for="Title" class="form-label">Başlıq</label>
                <input id="Title" name="Title" value="{{ old('Title', $Model->Title ?? '') }}"  class="form-control" maxlength="80" placeholder="Məs: Keyfiyyətli Xidmət" />
                {{ ve('Title') }}
            </div>

            <div>
                <label for="Description" class="form-label">Təsvir</label>
                <textarea id="Description" name="Description"  class="form-control" rows="3" maxlength="300" placeholder="Bir-iki cümlə ilə izah edin">{{ old('Description', $Model->Description ?? '') }}</textarea>
                {{ ve('Description') }}
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
            <a href="/Admin/Inform" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
