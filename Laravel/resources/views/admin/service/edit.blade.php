@extends('admin.layout', ['title' => 'Xidməti redaktə et'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Xidməti redaktə et', 'backUrl' => '/Admin/Service']])

<div class="adm-card" style="max-width:640px">
    <form action="/Admin/Service/Edit" method="post" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}"  type="hidden" />
            {{ vsum() }}
            <div>
                <label for="Name" class="form-label">Xidmətin adı</label>
                <input id="Name" name="Name" value="{{ old('Name', $Model->Name ?? '') }}"  class="form-control" placeholder="Məs: Mühərrik diaqnostikası" />
                {{ ve('Name') }}
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
            <a href="/Admin/Service" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
