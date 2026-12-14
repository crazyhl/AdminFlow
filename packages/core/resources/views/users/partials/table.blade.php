<!-- 成员数据表格卡片 -->
<div class="bg-white dark:bg-[#202020] rounded-xl border border-stone-200/70 dark:border-stone-800 shadow-[0_1px_3px_rgba(0,0,0,0.02)] overflow-hidden transition-colors duration-150 {{ $currentLayout === 'a' ? 'min-h-[460px] flex flex-col justify-between' : '' }}">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col" class="py-3 px-4">成员信息</th>
                    <th scope="col" class="py-3 px-4">角色分配</th>
                    <th scope="col" class="py-3 px-4">账号状态</th>
                    <th scope="col" class="py-3 px-4">创建时间</th>
                    <th scope="col" class="py-3 px-4 text-right">操作</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <!-- 成员信息 -->
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-300 flex items-center justify-center font-bold text-xs shrink-0 border border-stone-200/60 dark:border-stone-700">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-medium text-stone-900 dark:text-stone-100 flex items-center gap-1.5">
                                        <span>{{ $user->name }}</span>
                                        @if(auth('admin')->id() === $user->id)
                                            <span class="text-[10px] bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/60 px-1 rounded">当前登录</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-stone-400 font-mono">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>

                        <!-- 角色分配 -->
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($user->isSuperAdmin())
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900">
                                    {{ $user->role->label() }}
                                </span>
                            @elseif($user->role === \AdminFlow\Core\Enums\Role::EDITOR)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                                    {{ $user->role->label() }}
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-stone-100 dark:bg-stone-800 text-stone-600 dark:text-stone-400">
                                    {{ $user->role->label() }}
                                </span>
                            @endif
                        </td>

                        <!-- 账号状态 -->
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            @if($user->is_active)
                                <span class="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400 text-xs">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>正常</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-stone-400 dark:text-stone-500 text-xs">
                                    <span class="w-1.5 h-1.5 rounded-full bg-stone-400"></span>
                                    <span>已停用</span>
                                </span>
                            @endif
                        </td>

                        <!-- 创建时间 -->
                        <td class="py-3.5 px-4 whitespace-nowrap text-stone-400 dark:text-stone-500 font-mono text-[11px]">
                            {{ $user->created_at?->format('Y-m-d H:i') ?? '-' }}
                        </td>

                        <!-- 操作项 (完全使用自定义高保真 Modal，告别原生丑陋 confirm) -->
                        <td class="py-3.5 px-4 whitespace-nowrap text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <!-- 编辑按钮 -->
                                @can('update', $user)
                                    <button type="button" class="p-1 px-2 rounded-md hover:bg-stone-100 dark:hover:bg-stone-800 text-stone-600 dark:text-stone-400 hover:text-stone-900 dark:hover:text-stone-100 transition-colors" data-hs-overlay="#hs-modal-edit-user-{{ $user->id }}" title="编辑成员资料">
                                        <i class="bi bi-pencil-square text-xs"></i>
                                    </button>

                                    <button type="button" class="p-1 px-2 rounded-md hover:bg-stone-100 dark:hover:bg-stone-800 text-stone-600 dark:text-stone-400 hover:text-stone-900 dark:hover:text-stone-100 transition-colors" data-hs-overlay="#hs-modal-reset-password-{{ $user->id }}" title="重置登录密码">
                                        <i class="bi bi-key text-xs"></i>
                                    </button>
                                @endcan

                                <!-- 启停状态切换 (触发高保真确认 Modal) -->
                                @can('toggleStatus', $user)
                                    <button type="button" class="p-1 px-2 rounded-md hover:bg-stone-100 dark:hover:bg-stone-800 {{ $user->is_active ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }} transition-colors" data-hs-overlay="#hs-modal-confirm-toggle-{{ $user->id }}" title="{{ $user->is_active ? '停用账号' : '启用账号' }}">
                                        <i class="bi {{ $user->is_active ? 'bi-pause-circle' : 'bi-play-circle' }} text-xs"></i>
                                    </button>
                                @endcan

                                <!-- 删除账号 (触发高保真危险确认 Modal) -->
                                @can('delete', $user)
                                    <button type="button" class="p-1 px-2 rounded-md hover:bg-rose-50 dark:hover:bg-rose-950/40 text-rose-500 hover:text-rose-700 dark:hover:text-rose-400 transition-colors" data-hs-overlay="#hs-modal-confirm-delete-{{ $user->id }}" title="删除成员账号">
                                        <i class="bi bi-trash text-xs"></i>
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-stone-400 dark:text-stone-500 font-mono">
                            未查找到符合条件的成员记录
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- 分页组件 (深度适配深浅色模式) -->
    <div class="p-3.5 px-4 admin-table-footer flex items-center justify-between font-mono text-[11px]">
        <span>共 {{ $users->total() }} 名系统成员</span>
        @if($users->hasPages())
            <div hx-boost="true" hx-target="#member-results" hx-push-url="true">{{ $users->links('adminflow-core::pagination.nordic') }}</div>
        @else
            <span>状态正常 · 实时同步</span>
        @endif
    </div>
</div>

@include('adminflow-core::users.partials.modals')
