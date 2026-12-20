@extends('admin.layout', ['title' => 'Slaydı redaktə et'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Slaydı redaktə et', 'backUrl' => '/Admin/Slider']])
@include('admin.slider._slider-form', ['Model' => $Model])
@endsection
