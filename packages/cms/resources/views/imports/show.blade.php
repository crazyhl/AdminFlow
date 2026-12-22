@extends('adminflow-core::layouts.admin')

@section('title', 'Hugo 导入批次 #' . $batch->id)
@section('breadcrumb', 'Hugo 导入 / 批次 #' . $batch->id)

@section('content')
    @php($stats = $batch->stats ?? [])
    <div class="w-full space-y-6">
        <x-admin::page-header :title="'Hugo 导入批次 #' . $batch->id" :description="$batch->sourceTypeLabel() . ' · ' . $batch->sourceLabel()">
            <x-slot:actions>
                <a href="{{ route('admin.cms.imports.index') }}"
                   class="inline-flex h-8 items-center px-3 rounded-lg border border-stone-200 dark:border-stone-700 text-xs font-medium">返回列表</a>
            </x-slot:actions>
        </x-admin::page-header>

        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <x-admin::stat-card label="总数" :value="$stats['total'] ?? 0" :subtext="$batch->mode . ' / ' . $batch->status" />
            <x-admin::stat-card label="创建" :value="$stats['created'] ?? 0" color="emerald" />
            <x-admin::stat-card label="更新" :value="$stats['updated'] ?? 0" color="violet" />
            <x-admin::stat-card label="跳过" :value="$stats['skipped'] ?? 0" />
            <x-admin::stat-card label="冲突" :value="$stats['conflict'] ?? 0" color="amber" />
            <x-admin::stat-card label="失败" :value="$stats['failed'] ?? 0" color="rose" />
            <x-admin::stat-card label="警告" :value="$stats['warnings'] ?? 0" color="amber" />
            <x-admin::stat-card label="分类" :value="$stats['categories'] ?? 0" />
            <x-admin::stat-card label="标签" :value="$stats['tags'] ?? 0" />
            <x-admin::stat-card label="媒体" :value="$stats['media'] ?? 0" />
        </div>

        <div class="text-[11px] text-stone-500 font-mono">
            开始：{{ $batch->started_at?->format('Y-m-d H:i:s') ?? '-' }}
            · 结束：{{ $batch->finished_at?->format('Y-m-d H:i:s') ?? '-' }}
        </div>

        <x-admin::table-card>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="px-4 py-3 font-medium">源文件</th>
                        <th class="px-4 py-3 font-medium">标题</th>
                        <th class="px-4 py-3 font-medium">动作</th>
                        <th class="px-4 py-3 font-medium">slug</th>
                        <th class="px-4 py-3 font-medium">消息</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batch->report ?? [] as $entry)
                        <tr>
                            <td class="px-4 py-3.5 text-[11px] font-mono break-all">{{ $entry['source_id'] ?? '-' }}</td>
                            <td class="px-4 py-3.5 text-xs">{{ $entry['title'] ?? '-' }}</td>
                            <td class="px-4 py-3.5">
                                @php($action = $entry['action'] ?? 'unknown')
                                <x-admin::badge variant="{{ $action === 'created' || $action === 'updated' ? 'success' : ($action === 'failed' ? 'danger' : ($action === 'conflict' ? 'warning' : 'neutral')) }}">{{ $action }}</x-admin::badge>
                            </td>
                            <td class="px-4 py-3.5 text-[11px] font-mono break-all">{{ $entry['slug'] ?? '-' }}</td>
                            <td class="px-4 py-3.5 text-[11px] text-stone-500">
                                @forelse($entry['messages'] ?? [] as $message)
                                    <div>{{ $message }}</div>
                                @empty
                                    -
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-stone-500">该批次没有逐文件记录。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-admin::table-card>
    </div>
@endsection
