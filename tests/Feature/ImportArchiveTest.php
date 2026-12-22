<?php

namespace Tests\Feature;

use AdminFlow\CMS\Services\ImportArchiveService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use ZipArchive;

final class ImportArchiveTest extends TestCase
{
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
            File::delete($path);
        }
        parent::tearDown();
    }

    public function test_store_extracts_direct_and_wrapped_archives(): void
    {
        $service = app(ImportArchiveService::class);

        foreach (['direct' => 'content/posts/a.md', 'wrapped' => 'blog/content/posts/a.md'] as $label => $entry) {
            $prefix = $label === 'wrapped' ? 'blog/' : '';
            $path = $this->zip([
                $entry => "---\ntitle: {$label}\ndate: 2024-01-01T00:00:00+08:00\n---\n正文",
                $prefix . 'static/cover.txt' => 'cover',
            ]);
            $stored = $service->store(
                new UploadedFile($path, 'hugo-' . $label . '.zip', 'application/zip', null, true),
            );

            $this->assertDirectoryExists($stored['directory'] . '/content/posts');
            $this->assertFileExists($stored['directory'] . '/content/posts/a.md');
            $this->assertSame('hugo-' . $label . '.zip', $stored['filename']);
            $service->cleanup($stored['directory']);
            $this->assertDirectoryDoesNotExist($stored['directory']);
        }
    }

    public function test_store_rejects_unsafe_or_incomplete_archives_and_cleans_up(): void
    {
        $service = app(ImportArchiveService::class);
        $cases = [
            'missing content' => ['posts/a.md' => 'body'],
            'traversal' => ['content/posts/a.md' => 'body', '../evil.txt' => 'evil'],
            'absolute' => ['content/posts/a.md' => 'body', '/abs.txt' => 'evil'],
            'empty' => ['__MACOSX/._' => 'ignored'],
        ];
        foreach ($cases as $label => $entries) {
            $path = $this->zip($entries);
            try {
                $service->store(new UploadedFile($path, 'bad.zip', 'application/zip', null, true));
                $this->fail('archive should be rejected: ' . $label);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('archive', $exception->errors(), $label);
            }
            $this->assertSame([], Storage::disk('local')->directories('cms/imports'), $label);
            $this->assertFalse(Storage::disk('local')->exists('evil.txt'), $label);
        }
    }

    public function test_store_rejects_symlink_entries(): void
    {
        $path = $this->zip(['content/posts/a.md' => 'body']);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $zip->addFromString('link', 'content/posts/a.md');
        $zip->setExternalAttributesName('link', ZipArchive::OPSYS_UNIX, 0o120_777 << 16);
        $zip->close();

        try {
            app(ImportArchiveService::class)->store(new UploadedFile($path, 'link.zip', 'application/zip', null, true));
            $this->fail('symlink archive should be rejected');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('archive', $exception->errors());
        }
        $this->assertSame([], Storage::disk('local')->directories('cms/imports'));
    }

    public function test_store_rejects_archive_limits(): void
    {
        $path = $this->zip(['content/a.md' => 'a', 'content/b.md' => 'b']);
        config()->set('adminflow-cms.import.archive_max_entries', 1);
        try {
            app(ImportArchiveService::class)->store(new UploadedFile($path, 'many.zip', 'application/zip', null, true));
            $this->fail('entry limit should reject archive');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('archive', $exception->errors());
        }

        config()->set('adminflow-cms.import.archive_max_entries', 100);
        config()->set('adminflow-cms.import.archive_max_kilobytes', 1);
        $big = $this->zip(['content/a.md' => str_repeat('x', 2048)]);
        try {
            app(ImportArchiveService::class)->store(new UploadedFile($big, 'big.zip', 'application/zip', null, true));
            $this->fail('size limit should reject archive');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('archive', $exception->errors());
        }
        $this->assertSame([], Storage::disk('local')->directories('cms/imports'));
    }

    public function test_cleanup_and_prune_expired_protect_outside_paths(): void
    {
        $service = app(ImportArchiveService::class);
        $base = Storage::disk('local')->path('cms/imports');
        File::ensureDirectoryExists($base . '/old');
        File::ensureDirectoryExists($base . '/recent');
        touch($base . '/old', now()->subHours(25)->getTimestamp());
        touch($base . '/recent', now()->getTimestamp());

        $outside = storage_path('framework/testing/import-outside-' . uniqid());
        File::ensureDirectoryExists($outside);
        $service->cleanup($outside);
        $this->assertDirectoryExists($outside);

        $service->pruneExpired();
        $this->assertDirectoryDoesNotExist($base . '/old');
        $this->assertDirectoryExists($base . '/recent');
        File::deleteDirectory($outside);
    }

    /**
     * @param array<string, string> $entries
     */
    private function zip(array $entries): string
    {
        $path = storage_path('framework/testing/import-archive-' . uniqid() . '.zip');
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
}
