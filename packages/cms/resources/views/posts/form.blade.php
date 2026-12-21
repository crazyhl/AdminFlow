@extends('adminflow-core::layouts.admin')

@section('title', $post->exists ? '编辑内容 · ' . $post->title : '新建内容 · Markdown 写作')
@section('breadcrumb', $post->exists ? '编辑内容' : '新建内容')

@push('styles')
    @vite(['packages/cms/resources/css/cms.css'])
@endpush

@section('content')
    <form id="post-form" 
          method="POST" 
          action="{{ $post->exists ? route('admin.cms.posts.update', $post) : route('admin.cms.posts.store') }}" 
          hx-post="{{ $post->exists ? route('admin.cms.posts.update', $post) : route('admin.cms.posts.store') }}"
          hx-target="#form-alert-container"
          hx-swap="innerHTML"
          hx-disabled-elt="#btn-save-post"
          class="w-full space-y-6">
        @csrf
        @if($post->exists)
            @method('PUT')
        @endif

        <!-- 乐观并发锁版本隐藏域 -->
        <input type="hidden" name="lock_version" value="{{ old('lock_version', $post->lock_version) }}">

        <!-- 顶栏操作区 -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-stone-200/70 dark:border-stone-800">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.cms.posts.index') }}" class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 dark:hover:text-stone-200 hover:bg-stone-200/50 dark:hover:bg-stone-800 transition-colors" title="返回内容列表">
                    <i class="bi bi-arrow-left text-base"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-lg font-serif-nordic font-bold text-stone-900 dark:text-stone-100 tracking-tight">
                            {{ $post->exists ? '编辑内容' : '新建文章 / 独立页面' }}
                        </h1>
                        <span id="post-version-badge" class="text-[11px] font-mono bg-stone-200/70 dark:bg-stone-800 text-stone-600 dark:text-stone-400 px-2 py-0.5 rounded transition-all" title="并发版本保护机制">
                            v{{ old('lock_version', $post->lock_version) }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @if($post->exists)
                    <!-- 查看受保护预览 -->
                    <a href="{{ route('admin.cms.posts.preview', $post) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#202020] text-stone-700 dark:text-stone-300 text-xs font-medium hover:bg-stone-50 dark:hover:bg-stone-800 transition-colors shadow-2xs">
                        <i class="bi bi-eye text-xs"></i>
                        <span>受保护预览</span>
                    </a>

                    @can('delete', $post)
                        <!-- 删除内容 (调起 Preline UI 二次确认弹窗) -->
                        <button type="button" data-hs-overlay="#hs-modal-confirm-delete-{{ $post->id }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-rose-200 dark:border-rose-900/60 bg-white dark:bg-[#202020] text-rose-600 dark:text-rose-400 text-xs font-medium hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors shadow-2xs" title="彻底删除内容">
                            <i class="bi bi-trash text-xs"></i>
                            <span>删除</span>
                        </button>
                    @endcan
                @endif

                <!-- 保存按钮 (支持 Cmd+S / Ctrl+S 快捷键) -->
                <button type="submit" id="btn-save-post" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 text-xs font-medium hover:bg-stone-800 dark:hover:bg-stone-200 transition-colors shadow-xs disabled:opacity-70 disabled:cursor-not-allowed">
                    <svg id="save-spinner" class="animate-spin -ml-0.5 h-3.5 w-3.5 hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <i id="save-icon" class="bi bi-check2 text-xs"></i>
                    <span id="save-text">保存内容</span>
                    <kbd class="hidden sm:inline-block px-1.5 py-0.2 bg-stone-700 dark:bg-stone-300 text-stone-200 dark:text-stone-800 rounded text-[10px] font-mono">⌘S</kbd>
                </button>
            </div>
        </div>

        <!-- 异步挂载区：并发冲突 (409) 或校验异常 (422) 告警条 (HTMX 无刷新局部置换) -->
        <div id="form-alert-container" class="space-y-4 empty:hidden">
            @if(session('error'))
                @include('adminflow-cms::posts.partials.alert-conflict', ['message' => session('error')])
            @endif

            @if($errors->any())
                @include('adminflow-cms::posts.partials.alert-errors', ['errors' => $errors->all()])
            @endif
        </div>

        <!-- 文章元信息卡 (Notion 质感排印) -->
        <div class="p-6 rounded-2xl bg-white dark:bg-[#202020] border border-stone-200/70 dark:border-stone-800 space-y-5 shadow-2xs">
            <!-- 标题输入框 (微大字无框质感) -->
            <div>
                <input type="text" name="title" id="post-title" value="{{ old('title', $post->title) }}" placeholder="输入文章标题..." required class="w-full text-2xl font-serif-nordic font-bold text-stone-900 dark:text-stone-100 placeholder-stone-300 dark:placeholder-stone-600 border-0 border-b border-transparent hover:border-stone-200 dark:hover:border-stone-700 focus:border-stone-400 dark:focus:border-stone-500 focus:ring-0 bg-transparent px-0 py-1 transition-colors">
            </div>

            <!-- 固定链接 (Slug) 与前缀 -->
            <div class="flex items-center gap-1 text-xs font-mono text-stone-400 dark:text-stone-500">
                <span>https://site.local/posts/</span>
                <input type="text" name="slug" id="post-slug" value="{{ old('slug', $post->slug) }}" placeholder="自定义固定链接 (留空自动生成)" class="flex-1 max-w-sm px-2 py-1 rounded border border-stone-200 dark:border-stone-700 bg-stone-50 dark:bg-[#191919] text-xs text-stone-800 dark:text-stone-200 focus:outline-none focus:ring-1 focus:ring-stone-400">
            </div>

            @include('adminflow-cms::posts.partials.publishing')

            @include('adminflow-cms::posts.partials.taxonomy')

        <!-- 文章摘要 (可选) -->
            <div>
                <label class="block font-medium text-stone-600 dark:text-stone-400 mb-1 text-xs">文章摘要 (可选，留空将从正文自动提取)</label>
                <textarea name="summary" rows="2" placeholder="写一句简短的文章摘要..." class="w-full px-3 py-2 rounded-lg border border-stone-200 dark:border-stone-700 bg-stone-50/60 dark:bg-[#191919] text-xs text-stone-800 dark:text-stone-200 placeholder-stone-400 focus:ring-1 focus:ring-stone-400">{{ old('summary', $post->summary) }}</textarea>
            </div>
            <div>
                <label class="block font-medium text-stone-600 dark:text-stone-400 mb-1 text-xs">SEO 标题（可选，留空使用文章标题）</label>
                <input name="seo_title" maxlength="120" value="{{ old('seo_title', $post->seo_title) }}" class="w-full px-3 py-2 rounded-lg border border-stone-200 dark:border-stone-700 bg-stone-50/60 dark:bg-[#191919] text-xs text-stone-800 dark:text-stone-200 focus:ring-1 focus:ring-stone-400">
                @error('seo_title')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block font-medium text-stone-600 dark:text-stone-400 mb-1 text-xs">SEO 描述（可选，留空使用摘要或正文自动提取）</label>
                <textarea name="seo_description" maxlength="250" rows="2" class="w-full px-3 py-2 rounded-lg border border-stone-200 dark:border-stone-700 bg-stone-50/60 dark:bg-[#191919] text-xs text-stone-800 dark:text-stone-200 focus:ring-1 focus:ring-stone-400">{{ old('seo_description', $post->seo_description) }}</textarea>
                @error('seo_description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            @php
                $coverMediaId = old('cover_media_id', $post->cover_media_id);
                $coverFocusX = (int) old('cover_focus_x', $post->cover_focus_x ?? 50);
                $coverFocusY = (int) old('cover_focus_y', $post->cover_focus_y ?? 50);
                $coverRemoved = (bool) old('remove_cover', 0);
                $coverThumbUrl = $coverRemoved ? null : $post->coverThumbnailUrl();
                $coverHasImage = !$coverRemoved && filled($coverThumbUrl);
                $coverPosition = $coverFocusX . '% ' . $coverFocusY . '%';
            @endphp
            <div data-post-cover>
                <div class="flex items-center justify-between gap-3 mb-2">
                    <label class="block font-medium text-stone-600 dark:text-stone-400 text-xs">封面图</label>
                    <span class="text-[11px] text-stone-400 dark:text-stone-500">列表统一 16:10 · 焦点裁剪</span>
                </div>
                <div class="grid gap-4 sm:grid-cols-[minmax(0,320px)_minmax(0,1fr)]">
                    <div>
                        <div data-cover-preview tabindex="0"
                             class="relative aspect-[16/10] overflow-hidden rounded-lg border border-stone-200 bg-stone-100 dark:border-stone-700 dark:bg-stone-900 cursor-crosshair touch-none focus:outline-none focus:ring-2 focus:ring-stone-400">
                            <img data-cover-image src="{{ $coverThumbUrl }}" alt=""
                                 class="absolute inset-0 h-full w-full object-cover {{ $coverHasImage ? '' : 'hidden' }}"
                                 style="object-position: {{ $coverPosition }}">
                            <div data-cover-placeholder class="absolute inset-0 {{ $coverHasImage ? 'hidden' : 'flex' }} items-center justify-center bg-stone-100 text-stone-400 dark:bg-stone-900 dark:text-stone-500">
                                <span class="text-xs">尚未选择封面</span>
                            </div>
                            <button type="button" data-cover-marker aria-label="封面焦点，可用方向键调整"
                                    class="absolute hidden h-5 w-5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-stone-900/70 shadow-md focus:outline-none focus:ring-2 focus:ring-white dark:border-stone-900 dark:bg-stone-100/80"
                                    style="left: {{ $coverFocusX }}%; top: {{ $coverFocusY }}%;"></button>
                        </div>
                        <p class="mt-1.5 text-[11px] text-stone-400 dark:text-stone-500">点击或拖拽图片设置焦点；方向键微调。</p>
                    </div>
                    <div class="space-y-2.5">
                        <input type="hidden" name="cover_media_id" data-cover-media-id value="{{ $coverMediaId }}">
                        <input type="hidden" name="cover_focus_x" data-cover-focus-x value="{{ $coverFocusX }}">
                        <input type="hidden" name="cover_focus_y" data-cover-focus-y value="{{ $coverFocusY }}">
                        <input type="hidden" name="remove_cover" data-cover-remove value="{{ old('remove_cover', 0) }}">
                        <div class="flex flex-wrap gap-2">
                            @can('cms.media.view')
                                <button type="button" data-open-cover-picker data-hs-overlay="#post-cover-picker"
                                        hx-get="{{ route('admin.cms.media.picker', ['mode' => 'cover']) }}"
                                        hx-target="#post-cover-picker-content" hx-swap="innerHTML"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-stone-900 px-3 text-xs font-medium text-white hover:bg-stone-800 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-white">
                                    <i class="bi bi-image" aria-hidden="true"></i>
                                    <span>选择封面</span>
                                </button>
                            @endcan
                            <button type="button" data-cover-reset class="inline-flex h-8 items-center rounded-lg border border-stone-200 px-3 text-xs font-medium text-stone-600 hover:bg-stone-50 dark:border-stone-700 dark:text-stone-300 dark:hover:bg-stone-800">重置焦点</button>
                            <button type="button" data-cover-clear class="inline-flex h-8 items-center rounded-lg border border-rose-200 px-3 text-xs font-medium text-rose-600 hover:bg-rose-50 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/40">移除封面</button>
                        </div>
                        <label class="block">
                            <span class="mb-1 block text-xs font-medium text-stone-600 dark:text-stone-400">封面替代文本（可选）</span>
                            <input type="text" name="cover_alt" maxlength="255" value="{{ old('cover_alt', $post->cover_alt) }}" placeholder="留空则使用文章标题" class="w-full rounded-lg border border-stone-200 bg-stone-50/60 px-3 py-2 text-xs text-stone-800 placeholder-stone-400 focus:ring-1 focus:ring-stone-400 dark:border-stone-700 dark:bg-[#191919] dark:text-stone-200">
                        </label>
                        <p class="text-[11px] leading-relaxed text-stone-400 dark:text-stone-500">媒体封面优先于旧 URL；移除封面会同时清空两者。</p>
                    </div>
                </div>
            </div>
        </div>

        @include('adminflow-cms::posts.partials.editor')
    </form>

    @can('cms.media.view')
        <x-admin::modal id="post-media-picker" title="从媒体库插入图片" icon="bi-images" max-width="max-w-2xl" :scrollable="true" :reset-form="false">
            <div class="space-y-4 p-6">
                @can('cms.media.upload')
                    <div class="space-y-2" data-editor-media-upload="{{ route('admin.cms.media.store') }}">
                        <p class="text-xs text-stone-600 dark:text-stone-300">上传的图片可匿名访问，草稿内的图片也一样。</p>
                        <input type="file" id="post-media-image" accept="image/jpeg,image/png,image/webp" class="peer sr-only" aria-label="上传并插入图片">
                        <label for="post-media-image" class="inline-flex h-8 cursor-pointer items-center rounded-lg bg-stone-900 px-3.5 text-xs font-medium text-white peer-focus-visible:outline-2 peer-focus-visible:outline-emerald-600 dark:bg-stone-100 dark:text-stone-900">
                            上传并插入
                        </label>
                        <p data-picker-media-status role="status" aria-live="polite" class="empty:hidden text-xs text-stone-600 dark:text-stone-300"></p>
                    </div>
                @endcan
                <div id="post-media-picker-content" data-clear-modal-body class="min-h-24"></div>
            </div>
        </x-admin::modal>
    @endcan

    @can('cms.media.view')
        <x-admin::modal id="post-cover-picker" title="选择文章封面" icon="bi-image" max-width="max-w-2xl" :scrollable="true" :reset-form="false">
            <div class="space-y-4 p-6">
                <p class="text-xs text-stone-600 dark:text-stone-300">封面会在列表按 16:10 展示。选择后可在发布页拖拽焦点。</p>
                <div id="post-cover-picker-content" data-clear-modal-body class="min-h-24"></div>
            </div>
        </x-admin::modal>
    @endcan

    @if($post->exists)
        @can('delete', $post)
            <x-admin::delete-dialog
                id="hs-modal-confirm-delete-{{ $post->id }}"
                :action="route('admin.cms.posts.destroy', ['post' => $post, 'lock_version' => $post->lock_version])"
                title="确认彻底删除该内容？"
                :item="$post->title"
                confirmText="确认彻底删除"
            >
                <input type="hidden" name="lock_version" value="{{ $post->lock_version }}">
            </x-admin::delete-dialog>
        @endcan
    @endif
@endsection

@push('scripts')
    @vite(['packages/cms/resources/js/cms-editor.js', 'packages/cms/resources/js/post-cover.js'])
@endpush
