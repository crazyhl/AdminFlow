<section id="site-settings" class="space-y-5">
    <x-admin::page-header title="站点设置" description="维护站点资料和默认 SEO 文案。" />
    <form method="POST" action="{{ route('admin.cms.settings.update') }}" hx-post="{{ route('admin.cms.settings.update') }}"
          hx-target="#site-settings" hx-swap="outerHTML" hx-disabled-elt="find button[type='submit']"
          class="max-w-4xl rounded-xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#202020] overflow-hidden">
        @csrf
        @method('PATCH')
        @foreach([
            '站点信息' => ['site_name' => ['站点名称', 80, false], 'site_description' => ['站点简介', 200, true]],
            '默认 SEO' => ['seo_title' => ['默认 SEO 标题', 120, false], 'seo_description' => ['默认 SEO 描述', 250, true]],
        ] as $section => $fields)
            <div class="grid sm:grid-cols-[10rem_minmax(0,1fr)] gap-4 p-5 border-b border-stone-200 dark:border-stone-800">
                <h2 class="text-xs font-semibold">{{ $section }}</h2>
                <div class="space-y-4">
                    @foreach($fields as $field => [$label, $max, $multiline])
                        @php
                            $value = $errors->any() ? old($field, '') : $settings->{$field};
                            $style = 'w-full min-h-11 rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#191919] px-3 py-2 text-xs';
                        @endphp
                        <div>
                            <label for="{{ $field }}" class="block text-xs font-medium mb-1">{{ $label }}</label>
                            @if($multiline)
                                <textarea id="{{ $field }}" name="{{ $field }}" maxlength="{{ $max }}" rows="2" class="{{ $style }}">{{ $value }}</textarea>
                            @else
                                <input id="{{ $field }}" name="{{ $field }}" maxlength="{{ $max }}" value="{{ $value }}" class="{{ $style }}" @required($field === 'site_name')>
                            @endif
                            @error($field)
                                <p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
        <div class="flex justify-end bg-stone-50 dark:bg-stone-900/40 px-5 py-3">
            <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 text-xs font-medium hover:bg-stone-800 dark:hover:bg-stone-200 transition-colors shadow-xs">保存设置</button>
        </div>
    </form>
</section>
