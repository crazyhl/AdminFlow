@extends('adminflow-core::layouts.admin')

@section('title', '分类与标签')
@section('breadcrumb', '分类与标签')

@section('content')
    @include('adminflow-cms::taxonomy.panel')
@endsection
