@extends('admin.layout', ['title' => 'Mesaj'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => $Model->Subject, 'sub' => $Model->FullName . ' · ' . fmt($Model->CreatedDate, 'd.m.Y H:i'), 'backUrl' => '/Admin/ContactMessage']])

<div class="adm-card" style="max-width:820px">
    <div class="adm-card__body">
        <dl class="adm-dl mb-4">
            <dt>Ad Soyad</dt><dd>{{ $Model->FullName }}</dd>
            <dt>Email</dt><dd><a href="mailto:{{ $Model->Email }}">{{ $Model->Email }}</a></dd>
            <dt>Mövzu</dt><dd>{{ $Model->Subject }}</dd>
            <dt>Tarix</dt><dd>{{ fmt($Model->CreatedDate, 'd.m.Y H:i') }}</dd>
        </dl>
        <div class="adm-message-body">{{ $Model->Message }}</div>
    </div>
    <div class="adm-form-actions">
        <a href="mailto:{{ $Model->Email }}?subject={{ Uri->EscapeDataString('Re: ' + $Model->Subject) }}" class="btn btn-primary"><i class="fa-solid fa-reply"></i> Email ilə cavab ver</a>
        <form action="/Admin/ContactMessage/Delete/{{ $Model->Id }}" method="post" class="ms-auto">
{{ af() }}
            <button type="submit" class="btn btn-light text-danger" data-confirm="Mesaj silinsin?"><i class="fa-regular fa-trash-can"></i> Sil</button>
        </form>
    </div>
</div>
@endsection
