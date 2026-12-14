<form id="edit-user-form-{{ $user->id }}"
      method="POST"
      action="{{ route('admin.users.update', $user) }}"
      hx-put="{{ route('admin.users.update', $user) }}"
      hx-target="#edit-user-form-{{ $user->id }}"
      hx-swap="outerHTML">
    @csrf
    @method('PUT')
    <div class="p-6 space-y-4 text-xs">
        @include('adminflow-core::users.partials.fields', ['member' => $user])
    </div>

    <!-- 底部按钮区 -->
    <div class="px-6 py-3.5 bg-stone-50/60 dark:bg-stone-900/40 border-t border-stone-200/60 dark:border-stone-800/80 flex items-center justify-end gap-2.5">
        <button type="button"
                class="px-3.5 py-2 rounded-lg text-xs font-medium text-stone-600 dark:text-stone-400 hover:text-stone-900 dark:hover:text-stone-100 hover:bg-stone-200/50 dark:hover:bg-stone-800 transition-colors"
                data-hs-overlay="#hs-modal-edit-user-{{ $user->id }}">
            取消
        </button>
        <button type="submit"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 text-xs font-medium hover:bg-stone-800 dark:hover:bg-stone-200 transition-colors shadow-xs">
            <span>保存变更</span>
        </button>
    </div>
</form>
