@extends('adminflow-core::layouts.admin')
@section('title', '站点设置')
@section('breadcrumb', '站点设置')
@section('content')
    @include('adminflow-cms::site.settings-form')
@endsection
