<img src="{{ $image->thumbnailUrl() }}" alt="" loading="lazy" decoding="async"
     class="aspect-[16/10] w-full bg-stone-100 object-cover dark:bg-stone-800">
<span class="block min-w-0 space-y-0.5 px-3 py-2 text-xs">
    <span class="block truncate font-medium text-stone-900 dark:text-stone-100" title="{{ $image->original_name }}">{{ $image->original_name }}</span>
    <span class="block text-[11px] text-stone-500 dark:text-stone-400">{{ $image->metadata() }}</span>
</span>
