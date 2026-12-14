<!-- 添加成员 Modal -->
<!-- 成员操作相关的所有 Modal 容器 (置于 table 外部，符合 HTML5 规范，杜绝 DOM 错乱) -->
@foreach($users as $user)
    @can('update', $user)
        <!-- 编辑成员 Modal (使用 htmx 局部提交校验) -->
        <x-admin::modal id="hs-modal-edit-user-{{ $user->id }}" title="编辑成员资料" subtitle="更新成员姓名、登录邮箱与分配的系统角色" icon="bi-person-gear">
            @include('adminflow-core::users.partials.edit-form', ['user' => $user, 'roles' => $roles])
        </x-admin::modal>

        <!-- 重置密码 Modal (使用 htmx 局部提交校验) -->
        <x-admin::modal id="hs-modal-reset-password-{{ $user->id }}" title="重置登录密码" :subtitle="'正在为成员「' . $user->name . '」更新访问口令'" icon="bi-key">
            @include('adminflow-core::users.partials.reset-password-form', ['user' => $user])
        </x-admin::modal>
    @endcan

    <!-- 启停状态二次确认 -->
    @can('toggleStatus', $user)
        <x-admin::confirm-dialog
            id="hs-modal-confirm-toggle-{{ $user->id }}"
            :action="route('admin.users.toggle-active', $user)"
            :title="'确认' . ($user->is_active ? '停用' : '启用') . '成员账号？'"
            :message="'您正在操作成员「<strong>' . e($user->name) . '</strong>」。' . ($user->is_active ? '停用后该成员将无法登录后台，已建立的会话将被即时强退。' : '启用后将恢复该成员的所有后台访问与操作权限。')"
            :confirmText="'确认' . ($user->is_active ? '停用' : '启用')"
            :confirmColor="$user->is_active ? 'amber' : 'emerald'"
            :icon="$user->is_active ? 'bi-pause-circle' : 'bi-play-circle'"
        />
    @endcan

    <!-- 删除成员二次确认 -->
    @can('delete', $user)
        <x-admin::delete-dialog
            id="hs-modal-confirm-delete-{{ $user->id }}"
            :action="route('admin.users.destroy', $user)"
            title="确认永久删除该成员？"
            :item="$user->name"
            confirmText="确认永久删除"
            icon="bi-exclamation-triangle"
        />
    @endcan
@endforeach

@can('create', \AdminFlow\Core\Models\User::class)
    <x-admin::modal id="hs-modal-create-user" title="添加系统新成员" subtitle="为协作者分配访问账号与代码预设角色" icon="bi-person-plus">
        @include('adminflow-core::users.partials.create-form', ['roles' => $roles])
    </x-admin::modal>
@endcan
