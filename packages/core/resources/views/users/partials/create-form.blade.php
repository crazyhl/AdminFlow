<form id="create-user-form"
      method="POST"
      action="{{ route('admin.users.store') }}"
      hx-post="{{ route('admin.users.store') }}"
      hx-target="#create-user-form"
      hx-swap="outerHTML">
    @csrf
    <div class="p-6 space-y-4 text-xs">
        @include('adminflow-core::users.partials.fields', ['member' => null])
        <!-- 立即允许登录开关 -->
        <div class="flex items-center gap-2 pt-1">
            <input type="hidden" name="is_active" value="0">
            <span class="relative inline-flex size-4">
                <input type="checkbox" id="create-is-active" name="is_active" value="1"
                       @checked(old('is_active', '1') === '1')
                       class="peer size-4 appearance-none rounded border border-stone-300 dark:border-stone-600 checked:bg-stone-900 dark:checked:bg-stone-100">
                <svg class="pointer-events-none absolute inset-0 hidden size-4 text-white dark:text-stone-900 peer-checked:block" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="m3 8 3 3 7-7" stroke="currentColor" stroke-width="2"/>
                </svg>
            </span>
            <label for="create-is-active" class="text-xs text-stone-700 dark:text-stone-300">
                创建后立即允许登录后台
            </label>
        </div>
    </div>

    <!-- 底部按钮区 -->
    <div class="px-6 py-3.5 bg-stone-50/60 dark:bg-stone-900/40 border-t border-stone-200/60 dark:border-stone-800/80 flex items-center justify-end gap-2.5">
        <button type="button"
                class="px-3.5 py-2 rounded-lg text-xs font-medium text-stone-600 dark:text-stone-400 hover:text-stone-900 dark:hover:text-stone-100 hover:bg-stone-200/50 dark:hover:bg-stone-800 transition-colors"
                data-hs-overlay="#hs-modal-create-user">
            取消
        </button>
        <button type="submit"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 text-xs font-medium hover:bg-stone-800 dark:hover:bg-stone-200 transition-colors shadow-xs">
            <span>立即创建</span>
        </button>
    </div>
</form>
