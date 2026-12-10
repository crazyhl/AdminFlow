<div id="media-picker-results" class="space-y-3">
    <form method="get" action="{{ route('admin.cms.media.picker') }}"
          hx-get="{{ route('admin.cms.media.picker') }}" hx-target="#media-picker-results" hx-swap="outerHTML"
          hx-trigger="submit, input changed delay:300ms from:input[type=search], search from:input[type=search]" hx-sync="#media-picker-results:replace">
        <input type="search" name="search" id="media-picker-search" value="{{ $search }}" maxlength="100" placeholder="搜索文件名"
               aria-label="搜索文件名" class="h-8 w-full rounded-lg border border-stone-200 bg-white px-3 text-xs dark:border-stone-700 dark:bg-stone-900">
    </form>
    @if($images->isNotEmpty())
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach($images as $image)
                @if(($mode ?? 'insert') === 'cover')
                    <button type="button" data-cover-pick
                            data-cover-id="{{ $image->id }}"
                            data-cover-thumb="{{ $image->thumbnailUrl() }}"
                            data-cover-url="{{ $image->url() }}"
                            data-cover-alt="{{ $image->original_name }}"
                            title="设为封面"
                            class="overflow-hidden rounded-lg border border-stone-200 text-left hover:border-stone-400 focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-stone-700 dark:hover:border-stone-500">
                        @include('adminflow-cms::media.tile')
                        <span class="block border-t border-stone-200 px-2 py-1 text-center text-[11px] font-medium text-stone-600 dark:border-stone-700 dark:text-stone-300">设为封面</span>
                    </button>
                @else
                    <button type="button" data-media-insert="{{ $image->markdown() }}"
                            class="overflow-hidden rounded-lg border border-stone-200 text-left hover:border-stone-400 focus-visible:ring-2 focus-visible:ring-emerald-700 dark:border-stone-700 dark:hover:border-stone-500">
                        @include('adminflow-cms::media.tile')
                    </button>
                @endif
            @endforeach
        </div>
        @if($images->hasPages())
            <div hx-boost="true" hx-target="#media-picker-results" hx-swap="outerHTML" hx-push-url="false" hx-sync="#media-picker-results:replace">
                {{ $images->links('adminflow-core::pagination.nordic') }}
            </div>
        @endif
    @else
        <p class="rounded-lg bg-stone-50 p-4 text-center text-xs text-stone-500 dark:bg-stone-800 dark:text-stone-400">
            {{ $search === '' ? '媒体库还没有图片。' : '没有匹配的图片。' }}
        </p>
    @endif
</div>
