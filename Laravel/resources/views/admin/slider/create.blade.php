@extends('admin.layout', ['title' => 'Yeni slayd'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Yeni slayd', 'sub' => 'Ana səhifənin yuxarısındakı böyük slayder üçün yeni slayd.', 'backUrl' => '/Admin/Slider']])
@include('admin.slider._slider-form', ['Model' => $Model])
@endsection
