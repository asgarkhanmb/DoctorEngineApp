@extends('admin.layout', ['title' => 'Yeni xidmət'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Yeni xidmət', 'backUrl' => '/Admin/Service']])

<div class="adm-card" style="max-width:640px">
    <form action="/Admin/Service/Create" method="post" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            
            {{ vsum() }}
            <div>
                <label for="Name" class="form-label">Xidmətin adı</label>
                <input id="Name" name="Name" value="{{ old('Name', $Model->Name ?? '') }}"  class="form-control" placeholder="Məs: Mühərrik diaqnostikası" />
                {{ ve('Name') }}
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Əlavə et</button>
            <a href="/Admin/Service" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
