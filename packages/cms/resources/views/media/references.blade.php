@if($count > 0)
    <span class="inline-flex whitespace-nowrap rounded bg-emerald-50 px-1.5 py-0.5 text-[11px] text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">{{ $count }} 篇引用</span>
@else
    <span class="whitespace-nowrap text-[11px] text-stone-500 dark:text-stone-400">未发现引用</span>
@endif
