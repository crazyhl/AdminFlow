<!-- 搜索与筛选表单 -->
@php($filterUrl = route('admin.users.index'))
<form method="GET" hx-get="{{ $filterUrl }}" hx-target="#member-results" hx-push-url="true" hx-sync="this:replace"
      action="{{ $filterUrl }}" class="flex flex-wrap items-center gap-3">
    <input type="hidden" name="layout" value="{{ $currentLayout }}">
    <!-- 搜索输入框 -->
    <div class="relative flex-1 min-w-[200px]">
        <div class="absolute inset-y-0 start-0 flex items-center pointer-events-none ps-3 text-stone-400">
            <i class="bi bi-search text-xs"></i>
        </div>
        <input type="search" name="search" hx-get="{{ $filterUrl }}" hx-include="closest form" hx-trigger="input changed delay:300ms, search"
               value="{{ $filters['search'] ?? '' }}" placeholder="搜索成员姓名、登录邮箱..." class="py-1.5 ps-8 pe-3 block w-full bg-white dark:bg-[#202020] border border-stone-200/80 dark:border-stone-800 rounded-lg text-xs text-stone-800 dark:text-stone-200 placeholder:text-stone-400 focus:outline-hidden focus:border-stone-400 dark:focus:border-stone-600 transition-colors">
    </div>

    <div class="w-36">
        @include('adminflow-core::components.select', [
            'id' => 'member-role', 'name' => 'role', 'placeholder' => '全部预设角色',
            'options' => \AdminFlow\Core\Enums\Role::options(),
            'selected' => $filters['role'], 'autoSubmit' => true,
        ])
    </div>
    <div class="w-28">
        @include('adminflow-core::components.select', [
            'id' => 'member-status', 'name' => 'is_active', 'placeholder' => '全部状态',
            'options' => [1 => '启用', 0 => '停用'], 'selected' => $filters['is_active'], 'autoSubmit' => true,
        ])
    </div>

    <button type="submit" class="px-3 py-1.5 bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-300 hover:bg-stone-200 dark:hover:bg-stone-700 rounded-lg text-xs font-medium transition-colors">
        筛选
    </button>

    <a href="{{ route('admin.users.index', ['layout' => $currentLayout]) }}"
       hx-get="{{ route('admin.users.index', ['layout' => $currentLayout]) }}" data-reset-filters
       class="text-xs text-stone-400 hover:text-stone-600 dark:hover:text-stone-200">重置</a>
</form>
