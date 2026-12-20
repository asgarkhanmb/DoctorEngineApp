@extends('admin.layout', ['title' => 'Silmək'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Qeydi silmək', 'backUrl' => '/Admin/About']])

<div class="adm-card" style="max-width:560px">
    <div class="adm-card__body">
        <p>Bu qeyd və onun videosu silinəcək. Bu əməliyyat geri qaytarıla bilməz.</p>
        <strong>{{ $Model->Title }}</strong>
    </div>
    <form action="/Admin/About/Delete" method="post" class="adm-form-actions">
{{ af() }}
        <input type="hidden" name="id" value="{{ $Model->Id }}" />
        <button type="submit" class="btn btn-danger"><i class="fa-regular fa-trash-can"></i> Sil</button>
        <a href="/Admin/About" class="btn btn-light">Ləğv et</a>
    </form>
</div>
@endsection
