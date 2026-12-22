<section id="site-settings" class="space-y-5">
    <x-admin::page-header title="站点设置" description="维护站点资料、默认 SEO 与备案号覆盖。" />
    <form method="POST" action="{{ route('admin.cms.settings.update') }}" hx-post="{{ route('admin.cms.settings.update') }}"
          hx-target="#site-settings" hx-swap="outerHTML" hx-disabled-elt="find button[type='submit']"
          class="max-w-4xl rounded-xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#202020] overflow-hidden">
        @csrf
        @method('PATCH')
        @foreach([
            '站点信息' => ['site_name' => ['站点名称', 80, false], 'site_description' => ['站点简介', 200, true]],
            '默认 SEO' => ['seo_title' => ['默认 SEO 标题', 120, false], 'seo_description' => ['默认 SEO 描述', 250, true]],
            '备案号覆盖' => ['icp_number' => ['ICP 备案号（可选，留空沿用全局）', 64, false]],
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
                            @if($field === 'seo_title')<p class="mt-1 text-[11px] text-stone-500">用于首页标题。</p>@endif
                            @if($field === 'seo_description')<p class="mt-1 text-[11px] text-stone-500">用于无页面级描述时的回退。</p>@endif
                            @if($field === 'icp_number')<p class="mt-1 text-[11px] text-stone-500 dark:text-stone-400">仅覆盖前台页脚显示；留空时沿用 Core 系统设置中的全局 ICP 备案号。后台页脚始终显示 Core 全局值。</p>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
        @php($theme = old('frontend_theme', $settings->frontend_theme))
        <div class="grid sm:grid-cols-[10rem_minmax(0,1fr)] gap-4 p-5 border-b border-stone-200 dark:border-stone-800">
            <h2 class="text-xs font-semibold">前台主题</h2>
            <div>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach([
                        \AdminFlow\CMS\Models\SiteSettings::THEME_PROFILE => ['Profile Rail', '暖纸底色、左侧作者身份栏与细线文章流，先认识人，再读文章。'],
                        \AdminFlow\CMS\Models\SiteSettings::THEME_READING => ['Reading Room', '编辑式大标题、版本封面与右侧信息栏，每篇文章像一期。'],
                    ] as $value => [$label, $description])
                        <label class="cursor-pointer">
                            <input type="radio" name="frontend_theme" value="{{ $value }}" @checked($theme === $value) class="peer sr-only">
                            <span class="block h-full rounded-xl border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#191919] p-4 transition-colors peer-checked:border-stone-900 dark:peer-checked:border-stone-100 peer-checked:bg-stone-50 dark:peer-checked:bg-stone-800/40 peer-focus-visible:ring-2 peer-focus-visible:ring-stone-400">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold">{{ $label }}</span>
                                    <span aria-hidden="true" class="text-[10px] font-mono uppercase tracking-wider text-stone-400">theme</span>
                                </span>
                                <span class="mt-2 block text-xs leading-relaxed text-stone-500 dark:text-stone-400">{{ $description }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-stone-500 dark:text-stone-400">切换后立即影响前台首页、文章页、归档与分类标签页；后台视觉不受影响。</p>
                @error('frontend_theme')
                    <p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>
        </div>
        @php($autoApprove = old('comments_auto_approve', $settings->comments_auto_approve))
        <div class="grid sm:grid-cols-[10rem_minmax(0,1fr)] gap-4 p-5 border-b border-stone-200 dark:border-stone-800">
            <h2 class="text-xs font-semibold">评论</h2>
            <div>
                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input type="hidden" name="comments_auto_approve" value="0">
                    <span class="relative flex items-center justify-center">
                        <input type="checkbox" id="comments_auto_approve" name="comments_auto_approve" value="1" {{ $autoApprove ? 'checked' : '' }} class="peer appearance-none w-4 h-4 rounded-sm border border-stone-300 dark:border-stone-600 bg-white dark:bg-[#191919] checked:bg-stone-900 dark:checked:bg-stone-100 checked:border-stone-900 dark:checked:border-stone-100 focus:outline-none focus:ring-1 focus:ring-stone-400 transition-colors cursor-pointer">
                        <svg class="absolute w-2.5 h-2.5 text-white dark:text-stone-900 pointer-events-none opacity-0 peer-checked:opacity-100 transition-opacity" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor">
                            <path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <span class="text-xs font-medium text-stone-700 dark:text-stone-300">评论自动通过</span>
                </label>
                <p class="mt-2 text-xs text-stone-500 dark:text-stone-400">开启后，访客提交的评论将直接公开，无需人工审核。</p>
                @error('comments_auto_approve')
                    <p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div class="flex justify-end bg-stone-50 dark:bg-stone-900/40 px-5 py-3">
            <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 text-xs font-medium hover:bg-stone-800 dark:hover:bg-stone-200 transition-colors shadow-xs">保存设置</button>
        </div>
    </form>
</section>
