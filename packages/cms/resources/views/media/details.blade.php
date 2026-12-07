<div class="space-y-3 p-4 text-xs">
    <img src="{{ $image->thumbnailUrl() }}" alt="" decoding="async"
         class="h-36 w-full rounded-lg bg-stone-100 object-contain dark:bg-stone-800">
    <h2 class="break-all text-sm font-semibold">{{ $image->original_name }}</h2>
    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
        <dt class="text-stone-500 dark:text-stone-400">尺寸与大小</dt><dd>{{ $image->metadata() }}</dd>
        <dt class="text-stone-500 dark:text-stone-400">站内引用</dt>
        <dd>@include('adminflow-cms::media.references')</dd>
    </dl>
    <div class="space-y-2 border-t border-stone-200 pt-3 dark:border-stone-800">
        <a href="{{ $image->url() }}" target="_blank" rel="noopener"
           class="block truncate rounded-md bg-stone-100 px-2 py-1.5 font-mono text-[11px] underline-offset-2 hover:underline dark:bg-stone-800"
           title="{{ $image->url() }}">{{ $image->url() }}</a>
        <div class="flex flex-wrap gap-2">
            @foreach(['复制直链' => $image->url(), '复制 Markdown' => $image->markdown()] as $label => $value)
                <button type="button" data-media-copy="{{ $value }}"
                        class="inline-flex h-8 items-center rounded-lg border border-stone-200 px-2.5 hover:bg-stone-100 dark:border-stone-700 dark:hover:bg-stone-800">{{ $label }}</button>
            @endforeach
        </div>
    </div>
    @can('cms.media.upload')
        <button type="button"
                @if($insideModal ?? false)
                    data-media-delete="media-delete-{{ $image->id }}"
                @else
                    data-hs-overlay="#media-delete-{{ $image->id }}"
                @endif
                class="inline-flex h-8 items-center rounded-lg px-2 text-rose-700 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-950/40">删除图片</button>
    @endcan
</div>
