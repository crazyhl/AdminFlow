<?php

namespace AdminFlow\CMS\Commands;

use AdminFlow\CMS\Models\ImportBatch;
use AdminFlow\CMS\Services\HugoImportService;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use AdminFlow\Core\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

final class ImportHugo extends Command
{
    protected $signature = 'cms:import-hugo {path?} {--apply} {--dry-run} {--author=}';

    protected $description = '预检或导入 Hugo 博客内容（默认干跑）';

    public function handle(HugoImportService $service): int
    {
        if ($this->option('apply') && $this->option('dry-run')) {
            $this->error('--apply 与 --dry-run 不能同时使用。');

            return self::FAILURE;
        }

        $path = $this->resolvePath();
        if ($path === null) {
            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        $author = $this->resolveExplicitAuthor();
        if ($author === false) {
            return self::FAILURE;
        }
        if ($apply && $author === null) {
            $author = $this->resolveDefaultAuthor();
            if ($author === false) {
                return self::FAILURE;
            }
        }

        try {
            $batch = $service->run($path, $apply ? ImportBatch::MODE_APPLY : ImportBatch::MODE_DRY_RUN, $author);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($apply) {
            AuditLogger::record(
                action: 'cms.import.batch',
                target: $batch,
                details: ['stats' => $batch->stats],
                userId: $author?->id,
            );
        }

        $this->outputStats($batch);

        return self::SUCCESS;
    }

    private function resolvePath(): ?string
    {
        $path = $this->argument('path');
        if (!is_string($path) || trim($path) === '') {
            $configured = config('adminflow-cms.import.source_path');
            $path = is_string($configured) ? $configured : '';
        }

        if (trim($path) === '') {
            $this->error('请传入 Hugo 源目录，或设置 CMS_HUGO_PATH。');

            return null;
        }

        return $path;
    }

    private function resolveExplicitAuthor(): User|false|null
    {
        $email = $this->option('author');
        if (!is_string($email) || trim($email) === '') {
            return null;
        }

        $author = User::query()->where('email', $email)->where('role', Role::SUPER_ADMIN->value)->first();
        if ($author === null) {
            $this->error('找不到该邮箱对应的超级管理员。');

            return false;
        }

        return $author;
    }

    private function resolveDefaultAuthor(): User|false
    {
        $author = User::query()
            ->where('role', Role::SUPER_ADMIN->value)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
        if ($author === null) {
            $this->error('没有可用的超级管理员，请先运行 php artisan adminflow:admin-init。');

            return false;
        }

        return $author;
    }

    private function outputStats(ImportBatch $batch): void
    {
        $stats = $batch->stats ?? [];
        $this->table(['指标', '数量'], [
            ['总数', $stats['total'] ?? 0],
            ['创建', $stats['created'] ?? 0],
            ['更新', $stats['updated'] ?? 0],
            ['跳过', $stats['skipped'] ?? 0],
            ['冲突', $stats['conflict'] ?? 0],
            ['失败', $stats['failed'] ?? 0],
            ['警告', $stats['warnings'] ?? 0],
            ['分类', $stats['categories'] ?? 0],
            ['标签', $stats['tags'] ?? 0],
            ['媒体', $stats['media'] ?? 0],
        ]);

        $this->info('批次 ID：' . $batch->id);
        if (Route::has('admin.cms.imports.show')) {
            $this->line(route('admin.cms.imports.show', $batch));
        }
    }
}
