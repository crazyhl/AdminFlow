<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\ImportBatch;
use AdminFlow\CMS\Services\HugoImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Tests\TestCase;

final class HugoImportDryRunTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_reports_targets_without_writing_business_data(): void
    {
        $root = storage_path('framework/testing/hugo-dry-run-' . uniqid());
        File::ensureDirectoryExists($root . '/content/posts');
        File::put($root . '/content/posts/php.md', <<<'MD'
            ---
            title: PHP 文章
            date: 2024-01-02T03:04:05+08:00
            slug: php-article
            categories: [php, 算法]
            tags: [IOC, 客户端]
            ---
            第一段摘要。

            <!--more-->
            正文。
            MD);
        File::put(
            $root . '/content/posts/draft.md',
            "---\ntitle: 草稿\ndate: 2024-02-03T00:00:00+08:00\ndraft: true\n---\n草稿正文",
        );

        try {
            $batch = app(HugoImportService::class)->run($root, ImportBatch::MODE_DRY_RUN);

            $this->assertSame(ImportBatch::MODE_DRY_RUN, $batch->mode);
            $this->assertSame(ImportBatch::STATUS_COMPLETED, $batch->status);
            $this->assertSame(2, $batch->stats['total']);
            $this->assertSame(2, $batch->stats['created']);
            $this->assertDatabaseCount('cms_posts', 0);
            $this->assertDatabaseCount('cms_terms', 0);
            $this->assertDatabaseCount('cms_media', 0);
            $report = collect($batch->report)->keyBy('source_id');
            $this->assertArrayHasKey('posts/php.md', $report->all());
        } finally {
            File::deleteDirectory($root);
        }
    }

    public function test_missing_source_directory_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(HugoImportService::class)->run(
            storage_path('framework/testing/hugo-missing-' . uniqid()),
            ImportBatch::MODE_DRY_RUN,
        );
    }
}
