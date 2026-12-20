@extends('admin.layout', ['title' => 'Telefon blokunu redaktə et'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Telefon blokunu redaktə et', 'backUrl' => '/Admin/ContactPhone']])

<div class="adm-card" style="max-width:720px">
    <form action="/Admin/ContactPhone/Edit" method="post" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}"  type="hidden" />
            {{ vsum() }}
            <div class="row g-3">
                <div class="col-md-5">
                    <label for="Subtitle" class="form-label">Kiçik başlıq</label>
                    <input id="Subtitle" name="Subtitle" value="{{ old('Subtitle', $Model->Subtitle ?? '') }}"  class="form-control" placeholder="Məs: Bizimlə əlaqə" />
                    {{ ve('Subtitle') }}
                </div>
                <div class="col-md-7">
                    <label for="Title" class="form-label">Başlıq</label>
                    <input id="Title" name="Title" value="{{ old('Title', $Model->Title ?? '') }}"  class="form-control" placeholder="Məs: Rezervasiya ilə bağlı sualınız var?" />
                    {{ ve('Title') }}
                </div>
                <div class="col-12">
                    <label for="Description" class="form-label">Mətn</label>
                    <textarea id="Description" name="Description"  class="form-control" rows="4">{{ old('Description', $Model->Description ?? '') }}</textarea>
                    {{ ve('Description') }}
                </div>
                <div class="col-md-6">
                    <label for="PhoneNumber" class="form-label">Telefon nömrəsi</label>
                    <input id="PhoneNumber" name="PhoneNumber" value="{{ old('PhoneNumber', $Model->PhoneNumber ?? '') }}"  type="tel" class="form-control" placeholder="+994 77 305 13 19" />
                    {{ ve('PhoneNumber') }}
                </div>
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
            <a href="/Admin/ContactPhone" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
