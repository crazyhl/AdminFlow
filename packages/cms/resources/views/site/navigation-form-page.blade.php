@extends('adminflow-core::layouts.admin')
@section('title', $item->exists ? '编辑导航项' : '新建导航项')
@section('breadcrumb', $item->exists ? '编辑导航项' : '新建导航项')
@section('content')
    <section class="space-y-5">
        <x-admin::page-header :title="$item->exists ? '编辑导航项' : '新建导航项'" description="维护导航名称、链接目标与类型。">
            <x-slot:actions>
                <a href="{{ route('admin.cms.navigation.index') }}"
                   class="inline-flex h-8 items-center px-3 rounded-lg border border-stone-200 dark:border-stone-700 text-xs font-medium">
                    返回导航管理
                </a>
            </x-slot:actions>
        </x-admin::page-header>

        <div class="max-w-xl rounded-xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#202020] overflow-hidden">
            @include('adminflow-cms::site.navigation-form', ['standalone' => true])
        </div>
    </section>
@endsection
