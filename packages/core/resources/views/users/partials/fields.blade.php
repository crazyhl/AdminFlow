<!-- 成员姓名 -->
<div>
    <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">
        成员姓名 <span class="text-rose-500">*</span>
    </label>
    <input type="text"
           name="name"
           value="{{ old('name', $member?->name) }}"
           required
           @if(!$member) placeholder="输入成员姓名" @endif
           class="w-full px-3.5 py-2 rounded-lg bg-stone-50/70 dark:bg-stone-900/60 border {{ $errors->has('name') ? 'border-rose-400 focus:border-rose-500' : 'border-stone-200 dark:border-stone-800' }} text-xs text-stone-900 dark:text-stone-100 placeholder:text-stone-400 focus:bg-white dark:focus:bg-[#1a1a1a] focus:outline-hidden focus:border-stone-400 transition-colors">
    @if($errors->has('name'))
        <p class="text-rose-500 text-[11px] font-mono mt-1.5 flex items-center gap-1.5">
            <i class="bi bi-x-circle text-xs"></i> {{ $errors->first('name') }}
        </p>
    @endif
</div>

<!-- 登录邮箱 -->
<div>
    <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">
        登录邮箱 <span class="text-rose-500">*</span>
    </label>
    <input type="email"
           name="email"
           value="{{ old('email', $member?->email) }}"
           required
           @if(!$member) placeholder="user@example.com" @endif
           class="w-full px-3.5 py-2 rounded-lg bg-stone-50/70 dark:bg-stone-900/60 border {{ $errors->has('email') ? 'border-rose-400 focus:border-rose-500' : 'border-stone-200 dark:border-stone-800' }} text-xs text-stone-900 dark:text-stone-100 placeholder:text-stone-400 focus:bg-white dark:focus:bg-[#1a1a1a] focus:outline-hidden focus:border-stone-400 transition-colors">
    @if($errors->has('email'))
        <p class="text-rose-500 text-[11px] font-mono mt-1.5 flex items-center gap-1.5">
            <i class="bi bi-x-circle text-xs"></i> {{ $errors->first('email') }}
        </p>
    @endif
</div>

@if(!$member)
    <!-- 初始密码 -->
    <div>
        <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">
            初始登录密码 <span class="text-rose-500">*</span>
        </label>
        <input type="password"
               name="password"
               required
               minlength="8"
               placeholder="至少 8 位，包含英文字母与数字"
               class="w-full px-3.5 py-2 rounded-lg bg-stone-50/70 dark:bg-stone-900/60 border {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-500' : 'border-stone-200 dark:border-stone-800' }} text-xs text-stone-900 dark:text-stone-100 placeholder:text-stone-400 focus:bg-white dark:focus:bg-[#1a1a1a] focus:outline-hidden focus:border-stone-400 transition-colors">
        @if($errors->has('password'))
            <p class="text-rose-500 text-[11px] font-mono mt-1.5 flex items-center gap-1.5">
                <i class="bi bi-x-circle text-xs"></i> {{ $errors->first('password') }}
            </p>
        @endif
    </div>
@endif
<!-- 预设角色分配 -->
<div>
    <label class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1.5">
        预设角色分配 <span class="text-rose-500">*</span>
    </label>
    @if(!$member || auth('admin')->user()->can('assignRole', $member))
        @include('adminflow-core::components.select', [
            'id' => 'member-form-role-' . ($member?->id ?? 'new'), 'name' => 'role', 'placeholder' => '预设角色分配',
            'options' => \AdminFlow\Core\Enums\Role::options(),
            'selected' => old('role', $member?->role?->value ?? $roles[0]->value), 'allowEmpty' => false,
        ])
        @if($errors->has('role'))
            <p class="text-rose-500 text-[11px] font-mono mt-1.5 flex items-center gap-1.5">
                <i class="bi bi-x-circle text-xs"></i> {{ $errors->first('role') }}
            </p>
        @endif
    @else
        <div class="flex items-center justify-between p-2.5 rounded-lg bg-stone-100/60 dark:bg-stone-800/40 border border-stone-200/60 dark:border-stone-700/50">
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 font-mono">
                {{ $member->role->label() }}
            </span>
            <span class="text-[11px] text-stone-400 font-mono">本人账号禁止自调角色</span>
        </div>
    @endif
</div>
