<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\ImportBatch;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

final class ImportPreflightStreamTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $fixtures = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        foreach ($this->fixtures as $path) {
            if (is_dir($path)) {
                File::deleteDirectory($path);
                continue;
            }
            File::delete($path);
        }
        parent::tearDown();
    }

    public function test_streamed_upload_preflight_reports_extract_preflight_and_done(): void
    {
        $admin = $this->user();
        $zip = $this->zip([
            'content/posts/stream-post.md' => "---\ntitle: 流式预检测试\ndate: 2024-01-04T00:00:00+08:00\nslug: stream-post\n---\n正文",
            'static/note.txt' => 'note',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(
            route('admin.cms.imports.preflight'),
            [
                'source_type' => ImportBatch::SOURCE_UPLOAD,
                'archive' => new UploadedFile($zip, 'stream.zip', 'application/zip', null, true),
            ],
            ['X-Import-Progress' => '1', 'Accept' => 'application/json'],
        );
        $response->assertOk()->assertHeader('Content-Type', 'application/x-ndjson; charset=UTF-8');
        $events = $this->streamEvents($response->streamedContent());
        $stages = array_column($events, 'stage');
        $this->assertContains('extract', $stages);
        $this->assertContains('preflight', $stages);
        $this->assertContains('done', $stages);

        $extractLast = collect($events)->where('stage', 'extract')->last();
        $preflightLast = collect($events)->where('stage', 'preflight')->last();
        $done = collect($events)->firstWhere('stage', 'done');
        $this->assertSame(2, $extractLast['total']);
        $this->assertSame($extractLast['total'], $extractLast['done']);
        $this->assertSame(1, $preflightLast['total']);
        $this->assertSame(1, $preflightLast['done']);

        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $this->assertSame(ImportBatch::MODE_DRY_RUN, $batch->mode);
        $this->assertSame(route('admin.cms.imports.review', $batch), $done['redirect']);
        $this->assertDirectoryExists($batch->source_path . '/content');
    }

    public function test_streamed_path_preflight_reports_progress_and_done(): void
    {
        $admin = $this->user();
        $root = $this->source('stream-path-post');

        $response = $this->actingAs($admin, 'admin')->post(
            route('admin.cms.imports.preflight'),
            ['source_type' => 'path', 'source_path' => $root],
            ['X-Import-Progress' => '1', 'Accept' => 'application/json'],
        );
        $response->assertOk()->assertHeader('Content-Type', 'application/x-ndjson; charset=UTF-8');
        $events = $this->streamEvents($response->streamedContent());
        $stages = array_column($events, 'stage');
        $this->assertNotContains('extract', $stages);
        $this->assertContains('preflight', $stages);
        $this->assertContains('done', $stages);
        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $this->assertSame(
            route('admin.cms.imports.review', $batch),
            collect($events)->firstWhere('stage', 'done')['redirect'],
        );
    }

    public function test_streamed_invalid_archive_emits_error_and_cleans_up(): void
    {
        $admin = $this->user();
        $zip = $this->zip(['posts/no-content.md' => 'body']);

        $response = $this->actingAs($admin, 'admin')->post(
            route('admin.cms.imports.preflight'),
            [
                'source_type' => ImportBatch::SOURCE_UPLOAD,
                'archive' => new UploadedFile($zip, 'invalid.zip', 'application/zip', null, true),
            ],
            ['X-Import-Progress' => '1', 'Accept' => 'application/json'],
        );
        $response->assertOk();
        $events = $this->streamEvents($response->streamedContent());
        $error = collect($events)->firstWhere('stage', 'error');
        $this->assertIsArray($error);
        $this->assertStringContainsString('content', (string) $error['message']);
        $this->assertSame(0, ImportBatch::query()->count());
        $this->assertSame([], Storage::disk('local')->directories('cms/imports'));
    }

    private function user(): User
    {
        return User::query()->create([
            'name' => 'stream-admin',
            'email' => 'stream-' . uniqid() . '@import-ui.test',
            'password' => 'password',
            'role' => Role::SUPER_ADMIN,
            'is_admin' => true,
            'is_active' => true,
        ]);
    }

    private function source(string $slug): string
    {
        $root = storage_path('framework/testing/hugo-stream-' . uniqid());
        File::ensureDirectoryExists($root . '/content/posts');
        File::put(
            $root . '/content/posts/' . $slug . '.md',
            "---\ntitle: 流式预检测试 {$slug}\ndate: 2024-01-02T03:04:05+08:00\nslug: {$slug}\n---\n正文内容",
        );
        $this->fixtures[] = $root;

        return $root;
    }

    /**
     * @param array<string, string> $entries
     */
    private function zip(array $entries): string
    {
        $path = storage_path('framework/testing/import-stream-' . uniqid() . '.zip');
        File::ensureDirectoryExists(dirname($path));
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        foreach ($entries as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        $this->fixtures[] = $path;

        return $path;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function streamEvents(string $content): array
    {
        $events = [];
        foreach (explode("\n", trim($content)) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $decoded = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $this->assertIsArray($decoded);
            $events[] = $decoded;
        }
        $this->assertNotEmpty($events);

        return $events;
    }
}
