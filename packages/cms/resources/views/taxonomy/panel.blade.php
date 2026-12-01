<section id="taxonomy-panel" class="space-y-5">
    <div hidden hx-get="{{ route('admin.cms.taxonomy.index', $kind) }}"
         hx-trigger="taxonomyRefresh from:body" hx-include="#taxonomy-search"
         hx-target="#taxonomy-panel" hx-swap="outerHTML" hx-replace-url="true"></div>

    <x-admin::page-header title="分类与标签" description="维护分类和标签，查看关联内容。">
        <x-slot:actions>
            @can('cms.taxonomy.manage')
                <button type="button" data-hs-overlay="#taxonomy-form-new"
                        class="px-3.5 py-2 rounded-lg bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900 text-sm font-medium">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>新建{{ $label }}
                </button>
            @endcan
        </x-slot:actions>
    </x-admin::page-header>

    <nav aria-label="分类与标签" class="flex gap-5 border-b border-stone-200 dark:border-stone-800">
        @foreach(['category' => '分类', 'tag' => '标签'] as $tab => $tabLabel)
            <a href="{{ route('admin.cms.taxonomy.index', $tab) }}"
               hx-get="{{ route('admin.cms.taxonomy.index', $tab) }}" hx-target="#taxonomy-panel" hx-swap="outerHTML" hx-push-url="true"
               @if($tab === $kind) aria-current="page" @endif
               @class(['px-2 py-2.5 border-b-2 text-sm', 'border-stone-900 dark:border-stone-200 font-semibold' => $tab === $kind,
                  'border-transparent text-stone-600 dark:text-stone-400' => $tab !== $kind])>{{ $tabLabel }}</a>
        @endforeach
    </nav>

    <form id="taxonomy-search" method="GET" action="{{ route('admin.cms.taxonomy.index', $kind) }}"
          hx-get="{{ route('admin.cms.taxonomy.index', $kind) }}" hx-target="#taxonomy-panel" hx-swap="outerHTML" hx-push-url="true"
          hx-trigger="input changed delay:300ms from:#taxonomy-search-input, search from:#taxonomy-search-input, submit" class="flex flex-wrap gap-2">
        <input type="search" id="taxonomy-search-input" name="search" value="{{ $search }}" autocomplete="off" maxlength="100"
               aria-label="搜索{{ $label }}" placeholder="搜索{{ $label }}名称或标识"
               class="w-full max-w-sm px-3 py-2 text-sm rounded-lg border border-stone-200 dark:border-stone-700 bg-white dark:bg-[#202020]">
        <button type="submit" class="rounded-lg border border-stone-200 dark:border-stone-700 px-3 text-sm">搜索</button>
    </form>

    @if(session('taxonomy_form') !== null && $errors->any())
        <p role="alert" class="text-sm text-rose-700 dark:text-rose-300">{{ $errors->first() }}</p>
    @endif

    <x-admin::table-card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-100/60 dark:bg-stone-800/40 text-stone-600 dark:text-stone-300 border-b border-stone-200 dark:border-stone-800">
                    <tr>
                        <th scope="col" class="px-3 py-3 font-medium">名称</th>
                        <th scope="col" class="px-3 py-3 font-medium">标识</th>
                        <th scope="col" class="px-3 py-3 font-medium whitespace-nowrap">关联内容</th>
                        @can('cms.taxonomy.manage')
                            <th scope="col" class="px-3 py-3 font-medium text-right">操作</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200/60 dark:divide-stone-800">
                    @forelse($terms as $term)
                        <tr>
                            <td class="px-3 py-3 font-medium break-all">{{ $term->name }}</td>
                            <td class="px-3 py-3 font-mono text-xs break-all">{{ $term->slug }}</td>
                            <td class="px-3 py-3">
                                <a class="underline underline-offset-4" aria-label="查看{{ $term->name }}的关联内容"
                                   href="{{ route('admin.cms.posts.index', [($kind === 'category' ? 'category_id' : 'tag_id') => $term->id]) }}">{{ $term->posts_count }}</a>
                            </td>
                            @can('cms.taxonomy.manage')
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    <button type="button" data-hs-overlay="#taxonomy-form-{{ $term->id }}" class="px-1.5 py-2 hover:underline"
                                            aria-label="编辑{{ $term->name }}">编辑</button>
                                    <button type="button" data-hs-overlay="#taxonomy-delete-{{ $term->id }}"
                                            class="px-1.5 py-2 text-rose-700 dark:text-rose-300 hover:underline" aria-label="删除{{ $term->name }}">删除</button>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="{{ Gate::allows('cms.taxonomy.manage') ? 4 : 3 }}" class="px-4 py-8 text-center text-stone-500">没有匹配的{{ $label }}。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($terms->hasPages())
            <div hx-boost="true" hx-target="#taxonomy-panel" hx-swap="outerHTML" hx-push-url="true" class="px-3 py-2">
                {{ $terms->links('adminflow-core::pagination.nordic') }}
            </div>
        @else
            <p class="px-3 py-3 text-xs text-stone-600 dark:text-stone-400">共 {{ $terms->total() }} 个{{ $label }}</p>
        @endif
    </x-admin::table-card>

    @can('cms.taxonomy.manage')
        @foreach(collect([$newTerm])->concat($terms->items()) as $term)
            <x-admin::modal :id="'taxonomy-form-' . ($term->id ?? 'new')" :title="($term->exists ? '编辑' : '新建') . $label">
                @include('adminflow-cms::taxonomy.form', ['term' => $term])
            </x-admin::modal>
            @if($term->exists)
                <div hx-boost="true" hx-swap="none" hx-push-url="false">
                    <x-admin::delete-dialog :id="'taxonomy-delete-' . $term->id"
                        :action="route('admin.cms.taxonomy.destroy', [$kind, $term->id])"
                        :title="'删除' . $label"
                        :message="'删除「' . e($term->name) . '」会解除与相关内容的关联。'"
                        confirm-text="确认删除" />
                </div>
            @endif
        @endforeach
    @endcan
</section>
