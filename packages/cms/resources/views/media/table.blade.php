<x-admin::table-card>
    <table class="admin-table w-full text-left">
        <thead>
            <tr>
                <th scope="col" class="px-4 py-3">图片</th>
                <th scope="col" class="hidden px-4 py-3 sm:table-cell">站内引用</th>
                <th scope="col" class="px-4 py-3 text-right">操作</th>
            </tr>
        </thead>
        <tbody>
            @forelse($images as $image)
                <tr>
                    <td class="px-3 py-3.5 sm:px-4">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <img src="{{ $image->thumbnailUrl() }}" alt="" loading="lazy" decoding="async"
                                 class="h-8 w-11 shrink-0 rounded-md bg-stone-100 object-cover sm:w-12 dark:bg-stone-800">
                            <div class="min-w-0 max-w-40 sm:max-w-64">
                                <div class="truncate font-medium" title="{{ $image->original_name }}">{{ $image->original_name }}</div>
                                <div class="mt-0.5 whitespace-nowrap text-[11px] text-stone-500 dark:text-stone-400">{{ $image->metadata() }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="hidden px-4 py-3.5 sm:table-cell">
                        @include('adminflow-cms::media.references', ['count' => $counts[$image->id] ?? 0])
                    </td>
                    <td class="px-2 py-3.5 text-right sm:px-4">
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('admin.cms.media.show', $image->id) }}" data-hs-overlay="#media-info-modal"
                               hx-get="{{ route('admin.cms.media.show', $image->id) }}" hx-target="#media-info-content" hx-swap="innerHTML"
                               class="inline-flex h-8 items-center whitespace-nowrap rounded-lg border border-stone-200 px-2.5 hover:bg-stone-100 dark:border-stone-700 dark:hover:bg-stone-800">详情</a>
                            @can('cms.media.upload')
                                <button type="button" data-hs-overlay="#media-delete-{{ $image->id }}" aria-label="删除 {{ $image->original_name }}"
                                        class="inline-grid size-8 shrink-0 place-items-center rounded-lg text-rose-700 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-950/40">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="px-4 py-8 text-center text-stone-500 dark:text-stone-400">
                        {{ $search === '' ? '媒体库还没有图片。' : '没有匹配的图片。' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @if($images->hasPages())
        <x-slot:footer>
            @include('adminflow-cms::media.pagination')
        </x-slot:footer>
    @endif
</x-admin::table-card>
