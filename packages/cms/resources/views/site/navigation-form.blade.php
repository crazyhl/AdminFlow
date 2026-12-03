@php
    $key = $item->id ?? 'new';
    $standalone = $standalone ?? false;
    $modalTitle = $item->exists ? '编辑导航项' : '新建导航项';
    $showErrors = ($navigationValidation ?? false) || session('navigation_form') === $key;
    $kind = $showErrors ? old('kind', 'content') : ($item->external_url === null ? 'content' : 'external');
    $endpoint = $item->exists ? route('admin.cms.navigation.update', $item) : route('admin.cms.navigation.store');
    $style = 'w-full h-11 rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#191919] px-3 py-2 text-xs';
@endphp
<form id="navigation-fields-{{ $key }}" method="POST" action="{{ $endpoint }}"
      @unless($standalone) hx-post="{{ $endpoint }}" hx-target="this" hx-swap="outerHTML" hx-disabled-elt="find button[type='submit']" @endunless
      data-navigation-form data-modal-title="{{ $modalTitle }}" class="grid gap-4 p-6">
    @csrf
    @if($item->exists)
        @method('PATCH')
    @endif
    <label class="block text-xs">
        名称
        <input name="label" required maxlength="60" value="{{ $showErrors ? old('label') : $item->label }}" class="{{ $style }}">
    </label>
    <fieldset>
        <legend class="mb-1 text-xs">链接类型</legend>
        <div class="flex gap-2">
            @foreach(['content' => '站内内容', 'external' => '外部链接'] as $value => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="kind" value="{{ $value }}" @checked($kind === $value) class="peer sr-only">
                    <span class="inline-flex h-8 items-center px-3 rounded-lg border border-stone-200 dark:border-stone-700 text-xs font-medium
                                 peer-checked:bg-stone-100 dark:peer-checked:bg-stone-800 peer-focus-visible:ring-2">{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>
    <div data-navigation-target="content" @if($kind === 'external') hidden @endif>
        <label for="navigation-post-{{ $key }}" class="block mb-1 text-xs">文章或独立页面</label>
        @include('adminflow-cms::components.select', [
            'id' => 'navigation-post-' . $key, 'name' => 'post_id', 'placeholder' => '选择内容',
            'inModal' => !$standalone,
            'searchPlaceholder' => '搜索标题或类型',
            'searchNoResultText' => '没有匹配的文章或独立页面',
            'selected' => $showErrors ? old('post_id') : $item->post_id,
        ])
    </div>
    <div data-navigation-target="external" @if($kind !== 'external') hidden @endif>
        <label for="navigation-url-{{ $key }}" class="block mb-1 text-xs">HTTP 或 HTTPS 地址</label>
        <input id="navigation-url-{{ $key }}" name="external_url" type="text" inputmode="url" maxlength="500" placeholder="https://example.org"
               value="{{ $showErrors ? old('external_url') : $item->external_url }}" class="{{ $style }}">
    </div>
    @if($showErrors && $errors->any())
        <ul role="alert" class="space-y-1 text-xs text-rose-700 dark:text-rose-300">
            @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif
    <div class="flex justify-end gap-2">
        @if($standalone)
            <a href="{{ route('admin.cms.navigation.index') }}" class="inline-flex h-8 items-center px-3 rounded-lg border border-stone-200 dark:border-stone-700 text-xs font-medium">取消</a>
        @else
            <button type="button" data-hs-overlay="#navigation-form-modal" class="inline-flex h-8 items-center px-3 rounded-lg border border-stone-200 dark:border-stone-700 text-xs font-medium">取消</button>
        @endif
        <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 text-xs font-medium hover:bg-stone-800 dark:hover:bg-stone-200 transition-colors shadow-xs">保存导航项</button>
    </div>
</form>
