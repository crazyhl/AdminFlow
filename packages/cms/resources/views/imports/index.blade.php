@extends('adminflow-core::layouts.admin')

@section('title', 'Hugo 导入')
@section('breadcrumb', 'Hugo 导入')

@section('content')
    <div class="w-full space-y-6">
        <x-admin::page-header title="Hugo 导入" description="上传 ZIP 或选择服务器目录，先预检，再确认同步导入。">
            <x-slot:actions>
                <a href="{{ route('admin.cms.imports.create') }}"
                   class="inline-flex h-8 items-center px-3 rounded-lg bg-stone-900 text-white dark:bg-stone-100 dark:text-stone-900 text-xs font-medium">新建导入</a>
                <a href="{{ route('admin.cms.imports.index') }}"
                   class="inline-flex h-8 items-center px-3 rounded-lg border border-stone-200 dark:border-stone-700 text-xs font-medium">刷新</a>
            </x-slot:actions>
        </x-admin::page-header>

        <x-admin::table-card>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="px-4 py-3 font-medium">批次</th>
                        <th class="px-4 py-3 font-medium">时间</th>
                        <th class="px-4 py-3 font-medium">模式</th>
                        <th class="px-4 py-3 font-medium">状态</th>
                        <th class="px-4 py-3 font-medium">总数</th>
                        <th class="px-4 py-3 font-medium">创建</th>
                        <th class="px-4 py-3 font-medium">更新</th>
                        <th class="px-4 py-3 font-medium">跳过</th>
                        <th class="px-4 py-3 font-medium">冲突</th>
                        <th class="px-4 py-3 font-medium">失败</th>
                        <th class="px-4 py-3 font-medium text-right">详情</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                        @php($stats = $batch->stats ?? [])
                        <tr>
                            <td class="px-4 py-3.5">
                                <div class="text-xs font-mono">#{{ $batch->id }}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-stone-400 dark:text-stone-500">
                                    <span class="rounded bg-stone-100 px-1.5 py-0.5 text-[10px] text-stone-500 dark:bg-stone-800 dark:text-stone-400">{{ $batch->sourceTypeLabel() }}</span>
                                    <span class="break-all">{{ $batch->sourceLabel() }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-[11px] text-stone-500 font-mono whitespace-nowrap">
                                {{ $batch->started_at?->format('Y-m-d H:i') ?? $batch->created_at?->format('Y-m-d H:i') }}
                            </td>
                            <td class="px-4 py-3.5">
                                <x-admin::badge variant="{{ $batch->mode === 'apply' ? 'info' : 'neutral' }}">{{ $batch->mode }}</x-admin::badge>
                            </td>
                            <td class="px-4 py-3.5">
                                <x-admin::badge variant="{{ $batch->status === 'completed' ? 'success' : ($batch->status === 'failed' ? 'danger' : 'warning') }}">{{ $batch->status }}</x-admin::badge>
                            </td>
                            <td class="px-4 py-3.5 text-xs font-mono">{{ $stats['total'] ?? 0 }}</td>
                            <td class="px-4 py-3.5 text-xs font-mono">{{ $stats['created'] ?? 0 }}</td>
                            <td class="px-4 py-3.5 text-xs font-mono">{{ $stats['updated'] ?? 0 }}</td>
                            <td class="px-4 py-3.5 text-xs font-mono">{{ $stats['skipped'] ?? 0 }}</td>
                            <td class="px-4 py-3.5 text-xs font-mono">{{ $stats['conflict'] ?? 0 }}</td>
                            <td class="px-4 py-3.5 text-xs font-mono">{{ $stats['failed'] ?? 0 }}</td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route('admin.cms.imports.show', $batch) }}" class="text-xs font-medium hover:underline">查看</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="px-4 py-8 text-center text-stone-500">暂无导入批次。</td></tr>
                    @endforelse
                </tbody>
            </table>

            <x-slot:footer>
                @if($batches->hasPages())
                    {{ $batches->links('adminflow-core::pagination.nordic') }}
                @else
                    <p class="px-3 py-3 text-xs">共 {{ $batches->total() }} 个批次</p>
                @endif
            </x-slot:footer>
        </x-admin::table-card>
    </div>
@endsection
