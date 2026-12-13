<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\ImportBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class HugoImportSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_schema_and_config_are_available(): void
    {
        $this->assertTrue(Schema::hasColumns('cms_posts', [
            'source_id',
            'source_hash',
            'imported_hash',
            'source_modified_at',
        ]));
        $this->assertTrue(Schema::hasTable('cms_import_batches'));

        $batch = ImportBatch::query()->create([
            'mode' => ImportBatch::MODE_DRY_RUN,
            'status' => ImportBatch::STATUS_COMPLETED,
            'source_path' => '/tmp/hugo',
            'stats' => ['total' => 1],
            'report' => [['source_id' => 'posts/a.md']],
            'started_at' => now(),
        ]);

        $this->assertSame(1, $batch->fresh()->stats['total']);
        $this->assertSame('posts/a.md', $batch->fresh()->report[0]['source_id']);
        $this->assertSame('PHP', config('adminflow-cms.import.category_map')['php']);
        $this->assertSame(
            '运维',
            config('adminflow-cms.import.uncategorized')['posts/20200411利用Jenkins+Github自动部署hugo博客.md'],
        );
    }
}
