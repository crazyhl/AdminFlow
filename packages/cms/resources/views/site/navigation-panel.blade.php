<section id="navigation-panel" class="space-y-5">
    <div hidden hx-get="{{ route('admin.cms.navigation.index') }}"
         hx-trigger="navigationRefresh from:body" hx-target="#navigation-panel" hx-swap="outerHTML"></div>

    <x-admin::page-header title="导航管理" description="管理导航链接、显示顺序和启用状态。">
        <x-slot:actions>
            <a href="{{ route('admin.cms.navigation.create') }}"
               data-hs-overlay="#navigation-form-modal" data-modal-title="新建导航项"
               hx-get="{{ route('admin.cms.navigation.create') }}" hx-target="#navigation-form-container"
               hx-swap="innerHTML" hx-sync="#navigation-form-container:replace"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-stone-900 dark:bg-stone-100 text-stone-100 dark:text-stone-900 text-xs font-medium hover:bg-stone-800 dark:hover:bg-stone-200 transition-colors shadow-xs">
                <i class="bi bi-plus-lg text-xs" aria-hidden="true"></i>
                <span>新建导航项</span>
            </a>
        </x-slot:actions>
    </x-admin::page-header>
    @if($errors->any())
        <p role="alert" class="text-xs text-rose-700 dark:text-rose-300">{{ $errors->first() }}</p>
    @endif

    <x-admin::table-card>
        <table aria-label="导航项" class="admin-table max-sm:block">
                <thead class="max-sm:sr-only">
                    <tr>
                        @foreach(['顺序', '名称', '链接目标', '状态', '操作'] as $heading)
                            <th scope="col" class="px-4 py-3 font-medium last:text-right">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="max-sm:block">
                    @forelse($items as $item)
                        <tr class="max-sm:grid max-sm:grid-cols-[minmax(0,1fr)_auto] max-sm:p-2">
                            <td class="px-3 py-2 sm:px-4 sm:py-3.5 max-sm:row-start-3">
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
                                                    class="size-8 rounded-lg text-xs border border-stone-200 dark:border-stone-700 disabled:opacity-40">
                                                <i class="bi bi-arrow-{{ $direction }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-3 py-2 sm:px-4 sm:py-3.5 font-medium break-all max-sm:row-start-1">{{ $item->label }}</td>
                            <td class="px-3 py-2 sm:px-4 sm:py-3.5 break-all max-sm:col-span-2 max-sm:row-start-2">
                                @if($item->post)
                                    {{ $item->post->title }}
                                    <span class="mt-0.5 block text-[11px] text-stone-500 dark:text-stone-400">{{ $item->post->type->label() }} · {{ $item->post->status->label() }}</span>
                                @elseif($item->external_url)
                                    外部链接
                                    <span class="mt-0.5 block text-[11px] text-stone-500 dark:text-stone-400">{{ $item->external_url }}</span>
                                @else
                                    <span class="text-rose-700 dark:text-rose-300">内容已删除</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 sm:px-4 sm:py-3.5 whitespace-nowrap max-sm:col-start-2 max-sm:row-start-1">
                                <form method="POST" action="{{ route('admin.cms.navigation.status', $item) }}"
                                      hx-post="{{ route('admin.cms.navigation.status', $item) }}" hx-swap="none" hx-disabled-elt="find button">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_enabled" value="{{ $item->is_enabled ? '0' : '1' }}">
                                    <button type="submit" role="switch" aria-label="{{ $item->label }}启用状态" aria-checked="{{ $item->is_enabled ? 'true' : 'false' }}"
                                            @disabled(!$item->is_enabled && !$item->hasTarget())
                                            class="group inline-flex h-8 items-center rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-500 disabled:opacity-50">
                                        <x-admin::badge :variant="$item->is_enabled ? 'success' : 'neutral'"
                                            class="group-enabled:group-hover:underline">
                                            {{ $item->is_enabled ? '已启用' : '已停用' }}
                                        </x-admin::badge>
                                    </button>
                                </form>
                            </td>
                            <td class="px-3 py-2 sm:px-4 sm:py-3.5 text-right whitespace-nowrap max-sm:col-start-2 max-sm:row-start-3">
                                <a href="{{ route('admin.cms.navigation.edit', $item) }}"
                                   data-hs-overlay="#navigation-form-modal" data-modal-title="编辑导航项"
                                   hx-get="{{ route('admin.cms.navigation.edit', $item) }}" hx-target="#navigation-form-container"
                                   hx-swap="innerHTML" hx-sync="#navigation-form-container:replace"
                                   class="inline-flex h-8 items-center px-2 text-xs hover:underline"
                                   aria-label="编辑{{ $item->label }}">编辑</a>
                                <button type="button" data-hs-overlay="#navigation-delete-{{ $item->id }}" class="h-8 px-2 text-xs text-rose-700 dark:text-rose-300 hover:underline"
                                        aria-label="删除{{ $item->label }}">删除</button>
                            </td>
                        </tr>
                    @empty
                        <tr class="max-sm:block"><td colspan="5" class="max-sm:block p-8 text-center text-stone-600 dark:text-stone-400">暂无导航项。</td></tr>
                    @endforelse
                </tbody>
            </table>

        <x-slot:footer>
            <p class="px-3 py-3 text-xs">共 {{ $items->count() }} 项</p>
        </x-slot:footer>
    </x-admin::table-card>

    <x-admin::modal id="navigation-form-modal" title="导航项" :scrollable="true" :reset-form="false">
        <div id="navigation-form-container" data-clear-modal-body class="min-h-40"></div>
    </x-admin::modal>

    @foreach($items as $item)
        <div hx-boost="true" hx-swap="none" hx-push-url="false">
            <x-admin::delete-dialog :id="'navigation-delete-' . $item->id" :action="route('admin.cms.navigation.destroy', $item)"
                title="删除导航项" :item="$item->label" confirm-text="确认删除" />
        </div>
    @endforeach
</section>
