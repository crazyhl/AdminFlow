<!-- 属性折叠与控制胶囊栏 -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-4 border-t border-stone-100 dark:border-stone-800/80 text-xs">
    <div>
        <label class="block font-medium text-stone-600 dark:text-stone-400 mb-1">内容类型</label>
        <select name="type" data-hs-select='{
            "placeholder": "选择内容类型...",
            "toggleTag": "<button type=\"button\" aria-expanded=\"false\"></button>",
            "toggleClasses": "hs-select-disabled:pointer-events-none hs-select-disabled:opacity-50 relative py-1.5 ps-3 pe-8 flex gap-x-2 text-nowrap w-full cursor-pointer bg-stone-50/60 dark:bg-[#191919] border border-stone-200 dark:border-stone-700 rounded-lg text-start text-xs text-stone-800 dark:text-stone-200 focus:outline-hidden focus:ring-1 focus:ring-stone-400 transition-colors",
            "dropdownClasses": "mt-1.5 z-50 w-full p-1 space-y-0.5 bg-white dark:bg-[#191919] border border-stone-200 dark:border-stone-700 rounded-lg shadow-lg overflow-hidden overflow-y-auto max-h-60",
            "optionClasses": "py-1.5 px-2.5 w-full text-xs text-stone-800 dark:text-stone-200 cursor-pointer hover:bg-stone-100 dark:hover:bg-stone-800 rounded-md focus:outline-hidden focus:bg-stone-100 dark:focus:bg-stone-800",
            "optionTemplate": "<div class=\"flex justify-between items-center w-full\"><span data-title></span><span class=\"hidden hs-selected:block\"><svg class=\"shrink-0 size-3 text-stone-900 dark:text-stone-100\" xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" fill=\"none\" viewBox=\"0 0 24 24\" stroke=\"currentColor\" stroke-width=\"2.5\"><polyline points=\"20 6 9 17 4 12\"/></svg></span></div>",
            "extraMarkup": "<div class=\"absolute top-1/2 end-2.5 -translate-y-1/2 pointer-events-none\"><svg class=\"shrink-0 size-3 text-stone-500 dark:text-stone-400\" xmlns=\"http://www.w3.org/2000/svg\" width=\"24\" height=\"24\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"m6 9 6 6 6-6\"/></svg></div>"
        }' class="hidden">
            @foreach($types as $type)
                <option value="{{ $type->value }}" {{ old('type', $post->type?->value ?? 'post') === $type->value ? 'selected' : '' }}>
                    {{ $type->label() }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block font-medium text-stone-600 dark:text-stone-400 mb-1">发布状态</label>
        <select name="status" data-hs-select='{
            "placeholder": "选择发布状态...",
            "toggleTag": "<button type=\"button\" aria-expanded=\"false\"></button>",
            "toggleClasses": "hs-select-disabled:pointer-events-none hs-select-disabled:opacity-50 relative py-1.5 ps-3 pe-8 flex gap-x-2 text-nowrap w-full cursor-pointer bg-stone-50/60 dark:bg-[#191919] border border-stone-200 dark:border-stone-700 rounded-lg text-start text-xs text-stone-800 dark:text-stone-200 focus:outline-hidden focus:ring-1 focus:ring-stone-400 transition-colors",
            "dropdownClasses": "mt-1.5 z-50 w-full p-1 space-y-0.5 bg-white dark:bg-[#191919] border border-stone-200 dark:border-stone-700 rounded-lg shadow-lg overflow-hidden overflow-y-auto max-h-60",
            "optionClasses": "py-1.5 px-2.5 w-full text-xs text-stone-800 dark:text-stone-200 cursor-pointer hover:bg-stone-100 dark:hover:bg-stone-800 rounded-md focus:outline-hidden focus:bg-stone-100 dark:focus:bg-stone-800",
            "optionTemplate": "<div class=\"flex justify-between items-center w-full\"><span data-title></span><span class=\"hidden hs-selected:block\"><svg class=\"shrink-0 size-3 text-stone-900 dark:text-stone-100\" xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" fill=\"none\" viewBox=\"0 0 24 24\" stroke=\"currentColor\" stroke-width=\"2.5\"><polyline points=\"20 6 9 17 4 12\"/></svg></span></div>",
            "extraMarkup": "<div class=\"absolute top-1/2 end-2.5 -translate-y-1/2 pointer-events-none\"><svg class=\"shrink-0 size-3 text-stone-500 dark:text-stone-400\" xmlns=\"http://www.w3.org/2000/svg\" width=\"24\" height=\"24\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"m6 9 6 6 6-6\"/></svg></div>"
        }' class="hidden">
            @foreach($statuses as $status)
                <option value="{{ $status->value }}" {{ old('status', $post->status?->value ?? 'draft') === $status->value ? 'selected' : '' }}>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block font-medium text-stone-600 dark:text-stone-400 mb-1">发布时间 (可选)</label>
        <div class="relative">
            <input type="text"
                   id="published_at_picker"
                   name="published_at"
                   data-flatpickr
                   value="{{ old('published_at', $post->published_at ? $post->published_at->format('Y-m-d H:i') : now()->format('Y-m-d H:i')) }}"
                   placeholder="发布时间 (默认当前时间)"
                   autocomplete="off"
                   class="w-full ps-2.5 pe-8 py-1.5 rounded-lg border border-stone-200 dark:border-stone-700 bg-stone-50/60 dark:bg-[#191919] text-xs text-stone-800 dark:text-stone-200 placeholder:text-stone-400 dark:placeholder:text-stone-500 focus:outline-hidden focus:ring-1 focus:ring-stone-400 transition-colors cursor-pointer">
            <div class="absolute top-1/2 end-2.5 -translate-y-1/2 pointer-events-none text-stone-400 dark:text-stone-500">
                <svg class="size-3.5" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>
                </svg>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-6 pt-5">
        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
            <input type="hidden" name="is_pinned" value="0">
            <span class="relative flex items-center justify-center">
                <input type="checkbox" id="is_pinned" name="is_pinned" value="1" {{ old('is_pinned', $post->is_pinned) ? 'checked' : '' }} class="peer appearance-none w-4 h-4 rounded-sm border border-stone-300 dark:border-stone-600 bg-white dark:bg-[#191919] checked:bg-stone-900 dark:checked:bg-stone-100 checked:border-stone-900 dark:checked:border-stone-100 focus:outline-none focus:ring-1 focus:ring-stone-400 transition-colors cursor-pointer">
                <svg class="absolute w-2.5 h-2.5 text-white dark:text-stone-900 pointer-events-none opacity-0 peer-checked:opacity-100 transition-opacity" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor">
                    <path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                </svg>
            </span>
            <span class="text-xs font-medium text-stone-700 dark:text-stone-300">置顶显示</span>
        </label>

        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
            <input type="hidden" name="allow_comments" value="0">
            <span class="relative flex items-center justify-center">
                <input type="checkbox" id="allow_comments" name="allow_comments" value="1" {{ old('allow_comments', $post->allow_comments) ? 'checked' : '' }} class="peer appearance-none w-4 h-4 rounded-sm border border-stone-300 dark:border-stone-600 bg-white dark:bg-[#191919] checked:bg-stone-900 dark:checked:bg-stone-100 checked:border-stone-900 dark:checked:border-stone-100 focus:outline-none focus:ring-1 focus:ring-stone-400 transition-colors cursor-pointer">
                <svg class="absolute w-2.5 h-2.5 text-white dark:text-stone-900 pointer-events-none opacity-0 peer-checked:opacity-100 transition-opacity" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor">
                    <path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                </svg>
            </span>
            <span class="text-xs font-medium text-stone-700 dark:text-stone-300">开启评论</span>
        </label>
    </div>
</div>
