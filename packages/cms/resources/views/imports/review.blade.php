@extends('adminflow-core::layouts.admin')

@section('title', '预检与确认')
@section('breadcrumb', 'Hugo 导入 / 预检与确认')

@section('content')
    @php
        $stats = $batch->stats ?? [];
        $total = (int) ($stats['total'] ?? 0);
        $actionLabels = [
            'created' => '新建',
            'updated' => '更新',
            'skipped' => '跳过',
            'conflict' => '冲突',
            'failed' => '失败',
        ];
        $actionVariants = [
            'created' => 'success',
            'updated' => 'success',
            'skipped' => 'neutral',
            'conflict' => 'warning',
            'failed' => 'danger',
        ];
        $filters = ['all' => '全部'] + $actionLabels;
        $confirmMessage = '将按预检结果执行同步导入：待创建 <strong>' . (int) ($stats['created'] ?? 0)
            . '</strong> 项、待更新 <strong>' . (int) ($stats['updated'] ?? 0)
            . '</strong> 项、跳过 <strong>' . (int) ($stats['skipped'] ?? 0)
            . '</strong> 项、冲突 <strong>' . (int) ($stats['conflict'] ?? 0)
            . '</strong> 项、失败 <strong>' . (int) ($stats['failed'] ?? 0)
            . '</strong> 项。已存在且被人工修改的内容不会覆盖，冲突项保持跳过。导入期间请勿关闭页面。';
    @endphp

    <div class="w-full space-y-6">
        <x-admin::page-header title="预检与确认" description="核对预检结果后确认写入；当前尚未修改任何文章、分类、标签或媒体。">
            <x-slot:actions>
                <a href="{{ route('admin.cms.imports.index') }}"
                   class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-stone-200 px-3 text-xs font-medium text-stone-700 hover:bg-stone-50 dark:border-stone-700 dark:text-stone-300 dark:hover:bg-stone-800">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i>
                    <span>返回批次列表</span>
                </a>
                <a href="{{ route('admin.cms.imports.create') }}"
                   class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-stone-200 px-3 text-xs font-medium text-stone-700 hover:bg-stone-50 dark:border-stone-700 dark:text-stone-300 dark:hover:bg-stone-800">
                    <span>更换来源</span>
                </a>
            </x-slot:actions>
        </x-admin::page-header>

        <div class="flex items-center gap-3 text-xs" aria-label="导入步骤">
            <div class="flex items-center gap-2 text-stone-500 dark:text-stone-400">
                <span class="grid size-6 place-items-center rounded-full bg-emerald-50 font-mono text-[11px] text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                </span>
                <span>选择来源</span>
            </div>
            <span class="h-px flex-1 bg-stone-200 dark:bg-stone-800" aria-hidden="true"></span>
            <div class="flex items-center gap-2 font-semibold text-stone-900 dark:text-stone-100">
                <span class="grid size-6 place-items-center rounded-full bg-stone-900 font-mono text-[11px] text-white dark:bg-stone-100 dark:text-stone-900">2</span>
                <span>预检与确认</span>
            </div>
            <span class="text-[11px] text-stone-400 dark:text-stone-500">步骤 2 / 2</span>
        </div>

        <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_18rem]">
            <div class="min-w-0 space-y-5">
                <section class="rounded-xl border border-stone-200/70 bg-white dark:border-stone-800 dark:bg-[#202020]">
                    <div class="flex flex-col gap-3 border-b border-stone-200/70 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-stone-800">
                        <div class="min-w-0">
                            <div class="text-[11px] font-medium text-stone-400 dark:text-stone-500">导入来源</div>
                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                <x-admin::badge variant="neutral">{{ $batch->sourceTypeLabel() }}</x-admin::badge>
                                <span class="break-all text-xs font-medium text-stone-900 dark:text-stone-100">{{ $batch->sourceLabel() }}</span>
                            </div>
                        </div>
                        <div class="shrink-0 font-mono text-[11px] text-stone-500 dark:text-stone-400 sm:text-right">
                            <div>批次 #{{ $batch->id }} · dry_run</div>
                            <div class="mt-0.5">{{ $batch->started_at?->format('Y-m-d H:i') ?? $batch->created_at?->format('Y-m-d H:i') }}</div>
                        </div>
                    </div>

                    <div class="space-y-4 p-5">
                        <div class="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                            <i class="bi bi-shield-check mt-0.5 text-sm" aria-hidden="true"></i>
                            <span><strong>当前只是预检。</strong>确认后才会创建或更新内容；已存在且被人工修改的条目会保持冲突跳过。</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                            <x-admin::stat-card label="总数" :value="$stats['total'] ?? 0" />
                            <x-admin::stat-card label="新建" :value="$stats['created'] ?? 0" color="emerald" />
                            <x-admin::stat-card label="更新" :value="$stats['updated'] ?? 0" color="violet" />
                            <x-admin::stat-card label="跳过" :value="$stats['skipped'] ?? 0" />
                            <x-admin::stat-card label="失败" :value="$stats['failed'] ?? 0" color="rose" />
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach($filters as $key => $label)
                                @php
                                    $count = $key === 'all' ? $total : (int) ($stats[$key] ?? 0);
                                    $url = route('admin.cms.imports.review', $key === 'all' ? ['batch' => $batch] : ['batch' => $batch, 'action' => $key]);
                                @endphp
                                <a href="{{ $url }}"
                                   @class([
                                       'inline-flex h-7 items-center gap-1 rounded-md px-2.5 text-[11px] font-medium transition-colors',
                                       'bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900' => $action === $key,
                                       'border border-stone-200 bg-white text-stone-600 hover:bg-stone-50 dark:border-stone-700 dark:bg-[#191919] dark:text-stone-300 dark:hover:bg-stone-800' => $action !== $key,
                                   ])>
                                    <span>{{ $label }}</span>
                                    <span class="font-mono opacity-70">{{ $count }}</span>
                                </a>
                            @endforeach
                        </div>

                        <div class="overflow-x-auto rounded-lg border border-stone-200 dark:border-stone-800">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th class="px-4 py-3 font-medium">源文件</th>
                                        <th class="px-4 py-3 font-medium">动作</th>
                                        <th class="px-4 py-3 font-medium">Slug</th>
                                        <th class="px-4 py-3 font-medium">消息</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($report as $entry)
                                        @php($entryAction = (string) ($entry['action'] ?? 'unknown'))
                                        <tr>
                                            <td class="px-4 py-3.5">
                                                <div class="text-xs font-medium text-stone-900 dark:text-stone-100">{{ $entry['title'] ?? '-' }}</div>
                                                <div class="mt-0.5 break-all font-mono text-[10.5px] text-stone-400 dark:text-stone-500">{{ $entry['source_id'] ?? '-' }}</div>
                                            </td>
                                            <td class="px-4 py-3.5">
                                                <x-admin::badge :variant="$actionVariants[$entryAction] ?? 'neutral'">{{ $actionLabels[$entryAction] ?? $entryAction }}</x-admin::badge>
                                            </td>
                                            <td class="break-all px-4 py-3.5 font-mono text-[11px] text-stone-500 dark:text-stone-400">{{ $entry['slug'] ?? '-' }}</td>
                                            <td class="px-4 py-3.5 text-[11px] text-stone-500 dark:text-stone-400">
                                                @forelse($entry['messages'] ?? [] as $message)
                                                    <div>{{ $message }}</div>
                                                @empty
                                                    -
                                                @endforelse
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-8 text-center text-xs text-stone-500 dark:text-stone-400">当前筛选条件下没有报告记录。</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="flex flex-col gap-2 text-[11px] text-stone-500 dark:text-stone-400 sm:flex-row sm:items-center sm:justify-between">
                            <span>
                                显示 {{ $report->firstItem() ?? 0 }}–{{ $report->lastItem() ?? 0 }} 条，共 {{ $report->total() }} 条
                            </span>
                            @if($report->hasPages())
                                {{ $report->links('adminflow-core::pagination.nordic') }}
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            <aside class="space-y-4 xl:sticky xl:top-24">
                <section class="rounded-xl border border-stone-200/70 bg-white p-5 dark:border-stone-800 dark:bg-[#202020]">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-stone-900 dark:text-stone-100">写入摘要</h2>
                        <x-admin::badge variant="neutral">同步执行</x-admin::badge>
                    </div>
                    <dl class="mt-4 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-3 border-b border-stone-100 pb-2.5 dark:border-stone-800">
                            <dt class="text-stone-500 dark:text-stone-400">文章与独立页面</dt>
                            <dd class="font-medium text-stone-900 dark:text-stone-100">{{ $total }} 项</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-stone-100 pb-2.5 dark:border-stone-800">
                            <dt class="text-stone-500 dark:text-stone-400">分类</dt>
                            <dd class="font-mono font-medium">{{ $stats['categories'] ?? 0 }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-stone-100 pb-2.5 dark:border-stone-800">
                            <dt class="text-stone-500 dark:text-stone-400">标签</dt>
                            <dd class="font-mono font-medium">{{ $stats['tags'] ?? 0 }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-stone-100 pb-2.5 dark:border-stone-800">
                            <dt class="text-stone-500 dark:text-stone-400">本地媒体</dt>
                            <dd class="font-mono font-medium">{{ $stats['media'] ?? 0 }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-stone-500 dark:text-stone-400">警告</dt>
                            <dd class="font-mono font-medium">{{ $stats['warnings'] ?? 0 }}</dd>
                        </div>
                    </dl>

                    <button type="button" data-hs-overlay="#import-apply-confirm-{{ $batch->id }}"
                            class="mt-5 inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-stone-900 px-3.5 text-xs font-medium text-white transition-colors hover:bg-stone-800 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-stone-200">
                        <i class="bi bi-download" aria-hidden="true"></i>
                        <span>确认导入 {{ $total }} 项</span>
                    </button>
                    <p class="mt-2 text-center text-[11px] leading-relaxed text-stone-400 dark:text-stone-500">确认前会再次提示；同步执行期间请保持页面打开。</p>
                </section>

                <section class="rounded-xl border border-stone-200/70 bg-white p-5 dark:border-stone-800 dark:bg-[#202020]">
                    <h2 class="text-xs font-semibold text-stone-900 dark:text-stone-100">来源保护</h2>
                    <ul class="mt-3 space-y-2 text-[11px] leading-relaxed text-stone-500 dark:text-stone-400">
                        <li class="flex items-start gap-2">
                            <i class="bi bi-shield-check mt-0.5 text-xs" aria-hidden="true"></i>
                            <span>源目录保持只读，不会修改或删除原始文件。</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="bi bi-clock-history mt-0.5 text-xs" aria-hidden="true"></i>
                            <span>上传的临时目录在导入成功后清理，未确认的将在 24 小时后过期。</span>
                        </li>
                    </ul>
                </section>
            </aside>
        </div>

        <x-admin::confirm-dialog
            :id="'import-apply-confirm-' . $batch->id"
            :action="route('admin.cms.imports.apply', $batch)"
            title="确认执行导入？"
            :message="$confirmMessage"
            confirm-text="确认导入"
            confirm-color="stone"
            icon="bi-download"
        />
    </div>
@endsection
