@php
    $formKey = $term->id ?? 'new';
    $showErrors = ($taxonomyValidation ?? false) || session('taxonomy_form') === $formKey;
    $endpoint = $term->exists ? route('admin.cms.taxonomy.update', [$kind, $term->id]) : route('admin.cms.taxonomy.store', $kind);
@endphp
<form id="taxonomy-fields-{{ $formKey }}" method="POST" action="{{ $endpoint }}" hx-post="{{ $endpoint }}"
      hx-target="this" hx-swap="outerHTML" hx-disabled-elt="find button[type='submit']" class="space-y-4 p-6">
    @csrf
    @if($term->exists)
        @method('PATCH')
    @endif
    @foreach(['name' => ['名称', 60], 'slug' => ['标识', 72]] as $field => [$fieldLabel, $limit])
        <div>
            <label for="taxonomy-{{ $formKey }}-{{ $field }}" class="block mb-1 text-sm">{{ $fieldLabel }}</label>
            <input id="taxonomy-{{ $formKey }}-{{ $field }}" name="{{ $field }}" required maxlength="{{ $limit }}"
                   value="{{ $showErrors ? old($field, $term->{$field}) : $term->{$field} }}"
                   @if($showErrors && $errors->has($field)) aria-invalid="true" aria-describedby="taxonomy-error-{{ $formKey }}-{{ $field }}" @endif
                   class="w-full px-3 py-2 text-sm rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#191919]">
            @if($showErrors)
                @error($field)
                    <p id="taxonomy-error-{{ $formKey }}-{{ $field }}" role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            @endif
        </div>
    @endforeach
    <p class="text-xs text-stone-600 dark:text-stone-400">标识使用小写英文字母、数字或连字符，并在同一类型内唯一。</p>
    <div class="flex justify-end gap-2">
        <button type="button" data-hs-overlay="#taxonomy-form-{{ $formKey }}"
                class="px-3 py-2 rounded-lg border border-stone-200 dark:border-stone-700 text-sm">取消</button>
        <button type="submit" class="px-3 py-2 rounded-lg bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900 text-sm">保存</button>
    </div>
</form>
