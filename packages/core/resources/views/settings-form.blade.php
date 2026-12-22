<section id="core-settings" class="space-y-5">
    <x-admin::page-header title="系统设置" description="维护 Core 全局设置，供后台与 CMS 前台默认显示。" />
    <form method="POST" action="{{ route('admin.settings.update') }}" hx-post="{{ route('admin.settings.update') }}"
          hx-target="#core-settings" hx-swap="outerHTML" hx-disabled-elt="find button[type='submit']"
          class="max-w-4xl rounded-xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#202020] overflow-hidden">
        @csrf
        @method('PATCH')
        @php
            $old = old('icp_number', '');
            $value = $errors->any() ? (is_string($old) ? $old : '') : (string) ($settings->icp_number ?? '');
            $style = 'w-full min-h-11 rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#191919] px-3 py-2 text-xs';
        @endphp
        <div class="grid sm:grid-cols-[10rem_minmax(0,1fr)] gap-4 p-5 border-b border-stone-200 dark:border-stone-800">
            <h2 class="text-xs font-semibold">备案信息</h2>
            <div>
                <label for="icp_number" class="block text-xs font-medium mb-1">ICP 备案号</label>
                <input id="icp_number" name="icp_number" maxlength="64" value="{{ $value }}" class="{{ $style }}"
                       placeholder="例如：京ICP备12345678号-1" autocomplete="off">
                <p class="mt-1 text-[11px] text-stone-500 dark:text-stone-400">显示在后台页脚与前台页脚默认位置。CMS 站点设置中填写的备案号会覆盖前台显示；留空时不显示备案号。</p>
                @error('icp_number')
                    <p role="alert" class="mt-1 text-xs text-rose-700 dark:text-rose-300">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div class="flex justify-end bg-stone-50 dark:bg-[#1d1c1b] px-5 py-3">
            <button type="submit" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 text-xs font-medium hover:bg-stone-800 dark:hover:bg-stone-200 transition-colors shadow-xs">保存设置</button>
        </div>
    </form>
</section>
