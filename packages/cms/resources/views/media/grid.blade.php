@if($selected)
    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,2.6fr)_minmax(14rem,1fr)]">
        <div class="min-w-0 space-y-3">
            <div class="grid grid-cols-2 gap-3 xl:grid-cols-3">
                @foreach($images as $image)
                    <div class="relative">
                        <a id="media-tile-{{ $image->id }}" href="{{ route('admin.cms.media.index', $query + ['selected' => $image->id]) }}"
                           hx-boost="true" hx-target="#media-panel" hx-swap="outerHTML" hx-push-url="true" hx-sync="#media-panel:replace"
                           @if($selected->id === $image->id) aria-current="true" @endif
                           @class(['group hidden overflow-hidden rounded-lg border bg-white focus-visible:ring-2 focus-visible:ring-emerald-600 dark:bg-[#202020] lg:block',
                               'border-emerald-700 ring-1 ring-emerald-700 dark:border-emerald-400 dark:ring-emerald-400' => $selected->id === $image->id,
                               'border-stone-200 hover:border-stone-400 dark:border-stone-800 dark:hover:border-stone-600' => $selected->id !== $image->id])>
                            @include('adminflow-cms::media.tile')
                        </a>
                        <a href="{{ route('admin.cms.media.show', $image->id) }}" data-hs-overlay="#media-info-modal"
                           hx-get="{{ route('admin.cms.media.show', $image->id) }}" hx-target="#media-info-content" hx-swap="innerHTML"
                           class="block overflow-hidden rounded-lg border border-stone-200 bg-white dark:border-stone-800 dark:bg-[#202020] lg:hidden">
                            @include('adminflow-cms::media.tile')
                        </a>
                    </div>
                @endforeach
            </div>
            @include('adminflow-cms::media.pagination')
        </div>

        <section class="hidden overflow-hidden rounded-xl border border-stone-200/70 bg-white dark:border-stone-800 dark:bg-[#202020] lg:block" aria-label="所选图片详情">
            @include('adminflow-cms::media.details', ['image' => $selected, 'count' => $counts[$selected->id] ?? 0])
        </section>
    </div>
@else
    <p class="rounded-xl border border-stone-200/70 bg-white p-8 text-center text-xs text-stone-500 dark:border-stone-800 dark:bg-[#202020] dark:text-stone-400">
        {{ $search === '' ? '媒体库还没有图片。' : '没有匹配的图片。' }}
    </p>
@endif
