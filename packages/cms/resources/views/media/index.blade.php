@extends('adminflow-core::layouts.admin')

@section('title', '媒体库')
@section('breadcrumb', '媒体库')

@section('content')
    @include('adminflow-cms::media.panel')
@endsection

@push('scripts')
    @vite('packages/cms/resources/js/media.js')
@endpush
