@extends('layouts.app', ['title' => 'Canlı Çat', 'inlineChat' => true])

@section('content')
@include('partials.page-header', ['h' => 'Canlı Çat', 'sub' => 'Usta ilə birbaşa yazışın — şəkil və video da göndərə bilərsiniz.'])

<div class="container-xxl pb-4">
    <div class="container">
        @include('partials.chat-widget', ['chatFullPage' => true])
    </div>
</div>
@endsection
