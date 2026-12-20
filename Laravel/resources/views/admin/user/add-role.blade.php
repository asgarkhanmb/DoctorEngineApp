@extends('admin.layout', ['title' => 'Rol ver'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Rol ver', 'sub' => 'İstifadəçiyə yeni rol əlavə edin. “Admin” rolu bu panelə tam giriş verir.', 'backUrl' => '/Admin/User']])

<div class="adm-card" style="max-width:560px">
    <form action="/Admin/User/AddRole" method="post" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            {{ vsum() }}
            <div class="mb-3">
                <label for="UsernameId" class="form-label">İstifadəçi</label>
                <select id="UsernameId" name="UsernameId"  class="form-select">
                    <option value="">— seçin —</option>
                    @foreach ($users as $x)<option value="{{ $x->Id }}" @selected(old('UsernameId', $Model->UsernameId) == $x->Id)>{{ $x->UserName }}</option>@endforeach
                </select>
                {{ ve('UsernameId') }}
            </div>
            <div>
                <label for="RoleId" class="form-label">Rol</label>
                <select id="RoleId" name="RoleId"  class="form-select">
                    <option value="">— seçin —</option>
                    @foreach ($roles as $x)<option value="{{ $x->Id }}" @selected(old('RoleId', $Model->RoleId) == $x->Id)>{{ $x->Name }}</option>@endforeach
                </select>
                {{ ve('RoleId') }}
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Rol ver</button>
            <a href="/Admin/User" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
