@php
    $inModal = $inModal ?? false;
    $allowEmpty = $allowEmpty ?? true;
    $config = [
        'placeholder' => $placeholder,
        'optionAllowEmptyOption' => !($multiple ?? false),
        'toggleTag' => '<button type="button" aria-label="' . e($placeholder) . '" aria-expanded="false"><i aria-hidden="true" class="bi bi-chevron-down absolute end-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i></button>',
        'toggleClasses' => 'relative w-full rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#202020] py-2 ps-3 pe-8 text-start text-stone-800 dark:text-stone-200 focus:ring-1 focus:ring-stone-400 text-xs'
            . ($inModal ? ' h-11 truncate' : ''),
        'dropdownVerticalFixedPlacement' => $inModal ? 'top' : null,
        'dropdownClasses' => 'z-50 w-full min-w-36 overflow-y-auto rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#202020] p-1 shadow-lg'
            . ($inModal ? ' max-h-48' : ' mt-1 max-h-60'),
        'optionClasses' => 'cursor-pointer rounded-md px-2 py-2 text-xs text-stone-800 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-stone-800 focus:bg-stone-100 dark:focus:bg-stone-800',
        'optionTemplate' => '<div class="flex items-center justify-between gap-2"><span data-title></span><i aria-hidden="true" class="bi bi-check-lg hidden hs-selected:block"></i></div>',
    ];
    if (isset($searchPlaceholder)) {
        $config += [
            'hasSearch' => true,
            'searchPlaceholder' => $searchPlaceholder,
            'searchTemplate' => '<input type="search" aria-label="' . e($searchPlaceholder) . '" autocomplete="off" data-select-search>',
            'searchWrapperClasses' => 'sticky top-0 z-10 bg-white dark:bg-[#202020] p-1',
            'searchClasses' => 'w-full rounded-md border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#191919] px-2 py-2 text-xs text-stone-800 dark:text-stone-200 focus:ring-1 focus:ring-stone-400',
            'searchNoResultText' => $searchNoResultText ?? '没有匹配项',
            'searchNoResultClasses' => 'px-2 py-2 text-xs text-stone-600 dark:text-stone-400',
        ];
    }
@endphp
<select id="{{ $id }}" name="{{ $name }}" class="hidden" @if($multiple ?? false) multiple @endif
        @if($autoSubmit ?? false) hx-get="{{ $filterUrl }}" hx-trigger="change" hx-include="closest form" @endif
        aria-label="{{ $placeholder }}" data-hs-select="{{ json_encode($config, JSON_THROW_ON_ERROR) }}">
    @if($allowEmpty && !($multiple ?? false))
        <option value="">{{ $placeholder }}</option>
    @endif
    @foreach($options as $value => $option)
        <option value="{{ $value }}" @selected(in_array((string) $value, (array) $selected))>{{ $option }}</option>
    @endforeach
</select>
