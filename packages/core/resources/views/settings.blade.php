@extends('adminflow-core::layouts.admin')

@section('title', '系统设置')
@section('breadcrumb', '系统设置')

@section('content')
    @include('adminflow-core::settings-form')
@endsection
