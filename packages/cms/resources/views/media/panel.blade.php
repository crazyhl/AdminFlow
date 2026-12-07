<div id="media-panel" class="space-y-5"
     hx-get="{{ $refreshUrl }}" hx-trigger="mediaRefresh from:body"
     hx-target="this" hx-swap="outerHTML" hx-sync="this:replace">
    <x-admin::page-header title="媒体库" description="上传图片，复制公开直链和 Markdown 链接。">
        <x-slot:actions>
            @if($mode === 'grid')
                @can('cms.media.upload')
                    <button type="button" data-hs-overlay="#media-upload-modal" class="inline-flex h-8 items-center gap-2 rounded-lg bg-stone-900 px-3.5 text-xs font-medium text-white dark:bg-stone-100 dark:text-stone-900">
                        <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i> 上传图片
                    </button>
                @endcan
            @endif
        </x-slot:actions>
    </x-admin::page-header>

    <p class="rounded-lg border border-stone-200 bg-stone-100/60 px-3 py-2.5 text-xs text-stone-700 dark:border-stone-800 dark:bg-stone-800/50 dark:text-stone-300">
        <strong>公开图床。</strong>图片可匿名访问，插入草稿后仍然公开。
    </p>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="{{ route('admin.cms.media.index') }}"
              hx-get="{{ route('admin.cms.media.index') }}" hx-target="#media-panel" hx-swap="outerHTML"
              hx-trigger="submit, input changed delay:300ms from:input[type=search], search from:input[type=search]"
              hx-push-url="true" hx-sync="#media-panel:replace" role="search">
            <input type="hidden" name="view" value="{{ $mode }}">
            <input type="search" name="search" id="media-search" value="{{ $search }}" maxlength="100" placeholder="搜索文件名"
                   aria-label="搜索文件名" class="h-8 w-48 rounded-lg border border-stone-200 bg-white px-3 text-xs dark:border-stone-700 dark:bg-stone-900">
        </form>
        <div class="flex flex-wrap items-center gap-3">
            <span class="text-xs text-stone-500 dark:text-stone-400">{{ $images->total() }} 张图片</span>
            <nav aria-label="媒体库视图" class="inline-flex items-center gap-1 rounded-lg bg-stone-100 p-1 text-xs dark:bg-stone-800">
                @foreach(['workbench' => '上传工作台', 'grid' => '图片网格'] as $view => $label)
                    <a href="{{ route('admin.cms.media.index', ['view' => $view, 'search' => $search ?: null]) }}"
                       hx-boost="true" hx-target="#media-panel" hx-swap="outerHTML" hx-push-url="true" hx-sync="#media-panel:replace"
                       @if($mode === $view) aria-current="page" @endif
                       @class(['inline-flex h-8 items-center rounded-md px-3 font-medium',
                           'bg-white text-stone-900 shadow-2xs dark:bg-stone-700 dark:text-stone-100' => $mode === $view,
                           'text-stone-600 hover:bg-stone-200/60 dark:text-stone-300 dark:hover:bg-stone-700' => $mode !== $view])>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </div>

    @if($mode === 'grid')
        @include('adminflow-cms::media.grid')
        @can('cms.media.upload')
            <x-admin::modal id="media-upload-modal" title="上传图片" icon="bi-cloud-arrow-up" :reset-form="false">
                <div class="p-6">
                    @include('adminflow-cms::media.upload')
                </div>
            </x-admin::modal>
        @endcan
    @else
        <div @class(['grid items-start gap-4', 'xl:grid-cols-[minmax(15rem,0.75fr)_minmax(0,2fr)]' => Gate::allows('cms.media.upload')])>
            @can('cms.media.upload')
                <section class="rounded-xl border border-stone-200/70 bg-white p-4 dark:border-stone-800 dark:bg-[#202020]">
                    <h2 class="mb-3 text-xs font-semibold">上传图片</h2>
                    @include('adminflow-cms::media.upload')
                </section>
            @endcan
            @include('adminflow-cms::media.table')
        </div>
    @endif

    <x-admin::modal id="media-info-modal" title="图片详情" icon="bi-image" :scrollable="true" :reset-form="false">
        <div id="media-info-content" data-clear-modal-body class="min-h-24"></div>
    </x-admin::modal>

    @can('cms.media.upload')
        <div hx-boost="true" hx-target="this" hx-swap="none">
            @foreach($images as $image)
                @include('adminflow-cms::media.delete', ['referenceCount' => $counts[$image->id] ?? 0])
            @endforeach
        </div>
    @endcan
</div>
