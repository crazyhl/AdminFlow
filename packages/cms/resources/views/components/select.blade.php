@php
    $config = [
        'placeholder' => $placeholder,
        'optionAllowEmptyOption' => !($multiple ?? false),
        'toggleTag' => '<button type="button" aria-label="' . e($placeholder) . '" aria-expanded="false"></button>',
        'toggleClasses' => 'relative w-full rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#202020] py-2 ps-3 pe-8 text-start text-xs text-stone-800 dark:text-stone-200 focus:ring-1 focus:ring-stone-400',
        'dropdownClasses' => 'mt-1 z-50 w-full min-w-36 max-h-60 overflow-y-auto rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#202020] p-1 shadow-lg',
        'optionClasses' => 'cursor-pointer rounded-md px-2 py-2 text-xs text-stone-800 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-stone-800 focus:bg-stone-100 dark:focus:bg-stone-800',
        'optionTemplate' => '<div class="flex items-center justify-between gap-2"><span data-title></span><i aria-hidden="true" class="bi bi-check-lg hidden hs-selected:block"></i></div>',
        'extraMarkup' => '<i aria-hidden="true" class="bi bi-chevron-down absolute end-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>',
    ];
@endphp
<select id="{{ $id }}" name="{{ $name }}" class="hidden" @if($multiple ?? false) multiple @endif
        aria-label="{{ $placeholder }}" data-hs-select="{{ json_encode($config, JSON_THROW_ON_ERROR) }}">
    @unless($multiple ?? false)
        <option value="">{{ $placeholder }}</option>
    @endunless
    @foreach($options as $value => $option)
        <option value="{{ $value }}" @selected(in_array((string) $value, (array) $selected))>{{ $option }}</option>
    @endforeach
</select>
