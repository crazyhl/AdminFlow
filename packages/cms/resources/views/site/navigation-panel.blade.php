<section id="navigation-panel" class="space-y-5">
    <div hidden hx-get="{{ route('admin.cms.navigation.index') }}"
         hx-trigger="navigationRefresh from:body" hx-target="#navigation-panel" hx-swap="outerHTML"></div>

    <x-admin::page-header title="导航管理" description="管理导航链接、显示顺序和启用状态。">
        <x-slot:actions>
            <button type="button" data-hs-overlay="#navigation-form-new"
                    class="min-h-11 px-3.5 rounded-lg bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900 text-sm font-medium">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>新建导航项
            </button>
        </x-slot:actions>
    </x-admin::page-header>
    @if($errors->any())
        <p role="alert" class="text-sm text-rose-700 dark:text-rose-300">{{ $errors->first() }}</p>
    @endif

    <x-admin::table-card>
        <div class="overflow-x-auto">
            <table aria-label="导航项" class="w-full text-left text-sm max-sm:block">
                <thead class="max-sm:sr-only bg-stone-100/60 dark:bg-stone-800/40 text-stone-600 dark:text-stone-300">
                    <tr>
                        @foreach(['顺序', '名称', '链接目标', '状态', '操作'] as $heading)
                            <th scope="col" class="px-3 py-3 font-medium last:text-right">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="max-sm:block divide-y divide-stone-200 dark:divide-stone-800">
                    @forelse($items as $item)
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:p-2">
                            <td class="px-3 py-2 max-sm:row-start-3">
                                <div class="flex items-center gap-1">
                                    <span class="me-1 tabular-nums">{{ $loop->iteration }}</span>
                                    @foreach(['up' => '上移', 'down' => '下移'] as $direction => $label)
                                        <form method="POST" action="{{ route('admin.cms.navigation.move', $item) }}"
                                              hx-post="{{ route('admin.cms.navigation.move', $item) }}" hx-swap="none" hx-disabled-elt="find button">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="direction" value="{{ $direction }}">
                                            <button type="submit" aria-label="{{ $label }}{{ $item->label }}" title="{{ $label }}"
                                                    @disabled($direction === 'up' ? $loop->parent->first : $loop->parent->last)
                                                    class="size-11 rounded-lg border border-stone-200 dark:border-stone-700 disabled:opacity-40">
                                                <i class="bi bi-arrow-{{ $direction }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-3 py-2 font-medium break-all max-sm:row-start-1">{{ $item->label }}</td>
                            <td class="px-3 py-2 break-all max-sm:col-span-2 max-sm:row-start-2">
                                @if($item->post)
                                    {{ $item->post->title }}
                                    <span class="block text-xs text-stone-600 dark:text-stone-400">{{ $item->post->type->label() }} · {{ $item->post->status->label() }}</span>
                                @elseif($item->external_url)
                                    外部链接
                                    <span class="block text-xs text-stone-600 dark:text-stone-400">{{ $item->external_url }}</span>
                                @else
                                    <span class="text-rose-700 dark:text-rose-300">内容已删除</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap max-sm:col-start-2 max-sm:row-start-1">
                                <form method="POST" action="{{ route('admin.cms.navigation.status', $item) }}"
                                      hx-post="{{ route('admin.cms.navigation.status', $item) }}" hx-swap="none" hx-disabled-elt="find button">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_enabled" value="{{ $item->is_enabled ? '0' : '1' }}">
                                    <button type="submit" role="switch" aria-label="{{ $item->label }}启用状态" aria-checked="{{ $item->is_enabled ? 'true' : 'false' }}"
                                            @disabled(!$item->is_enabled && !$item->hasTarget())
                                            @class(['min-h-11 px-3 rounded-lg border border-stone-200 dark:border-stone-700 disabled:opacity-50',
                                                    'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200' => $item->is_enabled])>
                                        {{ $item->is_enabled ? '已启用' : '已停用' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-3 py-2 text-right whitespace-nowrap max-sm:col-start-2 max-sm:row-start-3">
                                <button type="button" data-hs-overlay="#navigation-form-{{ $item->id }}" class="min-h-11 px-2 hover:underline"
                                        aria-label="编辑{{ $item->label }}">编辑</button>
                                <button type="button" data-hs-overlay="#navigation-delete-{{ $item->id }}" class="min-h-11 px-2 text-rose-700 dark:text-rose-300 hover:underline"
                                        aria-label="删除{{ $item->label }}">删除</button>
                            </td>
                        </tr>
                    @empty
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:p-2"><td colspan="5" class="p-8 text-center text-stone-600 dark:text-stone-400">暂无导航项。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="px-3 py-3 text-xs text-stone-600 dark:text-stone-400 border-t border-stone-200 dark:border-stone-800">共 {{ $items->count() }} 项</p>
    </x-admin::table-card>

    @foreach(collect([$newItem])->concat($items) as $item)
        <x-admin::modal :id="'navigation-form-' . ($item->id ?? 'new')" :title="$item->exists ? '编辑导航项' : '新建导航项'" :scrollable="true">
            @include('adminflow-cms::site.navigation-form')
        </x-admin::modal>
        @if($item->exists)
            <div hx-boost="true" hx-swap="none" hx-push-url="false">
                <x-admin::delete-dialog :id="'navigation-delete-' . $item->id" :action="route('admin.cms.navigation.destroy', $item)"
                    title="删除导航项" :item="$item->label" confirm-text="确认删除" />
            </div>
        @endif
    @endforeach
</section>
