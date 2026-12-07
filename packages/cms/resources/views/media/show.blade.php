@extends('adminflow-core::layouts.admin')

@section('title', '图片详情')
@section('breadcrumb', '图片详情')

@section('content')
    <div class="space-y-5">
        <x-admin::page-header title="图片详情">
            <x-slot:actions>
                <a href="{{ route('admin.cms.media.index') }}"
                   class="inline-flex h-8 items-center rounded-lg border border-stone-200 px-3 text-xs hover:bg-stone-100 dark:border-stone-700 dark:hover:bg-stone-800">返回媒体库</a>
            </x-slot:actions>
        </x-admin::page-header>
        <section class="max-w-xl rounded-xl border border-stone-200 bg-white dark:border-stone-800 dark:bg-[#202020]">
            @include('adminflow-cms::media.details')
        </section>
        @can('cms.media.upload')
            @include('adminflow-cms::media.delete', ['referenceCount' => $count])
        @endcan
    </div>
@endsection

@push('scripts')
    @vite('packages/cms/resources/js/media.js')
@endpush
