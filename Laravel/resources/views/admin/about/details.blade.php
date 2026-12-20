@extends('admin.layout', ['title' => 'Haqqımızda'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => blank($Model->Title) ? '(başlıqsız)' : $Model->Title, 'backUrl' => '/Admin/About']])

<div class="adm-card" style="max-width:820px">
    @if (!blank($Model->VideoPath))
        <div class="p-3 pb-0">@include('partials.video-frame', ['src' => $Model->VideoPath])</div>
    @endif
    <div class="adm-card__body">
        <p class="mb-0" style="white-space:pre-wrap">{{ $Model->Description }}</p>
    </div>
    <div class="adm-form-actions">
        <a href="/Admin/About/Edit/{{ $Model->Id }}" class="btn btn-primary"><i class="fa-solid fa-pen"></i> Redaktə et</a>
    </div>
</div>
@endsection
