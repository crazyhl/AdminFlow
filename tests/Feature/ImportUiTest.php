<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\ImportBatch;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

final class ImportUiTest extends TestCase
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

    public function test_wizard_requires_super_admin_for_every_step(): void
    {
        $editor = $this->user(Role::EDITOR);
        $admin = $this->user(Role::SUPER_ADMIN);
        $root = $this->source('permission-post');
        $batch = $this->batch(['source_path' => $root, 'source_name' => $root]);

        $this->get(route('admin.cms.imports.create'))->assertRedirect(route('admin.login'));
        $this->actingAs($editor, 'admin')->get(route('admin.cms.imports.index'))->assertForbidden();
        $this->actingAs($editor, 'admin')->get(route('admin.cms.imports.create'))->assertForbidden();
        $this->actingAs($editor, 'admin')->post(route('admin.cms.imports.preflight'), [
            'source_type' => 'path',
            'source_path' => $root,
        ])->assertForbidden();
        $this->actingAs($editor, 'admin')->get(route('admin.cms.imports.review', $batch))->assertForbidden();
        $this->actingAs($editor, 'admin')->post(route('admin.cms.imports.apply', $batch))->assertForbidden();

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.create'))
            ->assertOk()
            ->assertSee('新建 Hugo 导入')
            ->assertSee('name="source_type"', false)
            ->assertSee('name="archive"', false)
            ->assertSee('name="source_path"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('data-progress-panel', false)
            ->assertSee('data-progress-stage="upload"', false)
            ->assertSee('data-progress-stage="extract"', false)
            ->assertSee('data-progress-stage="preflight"', false)
            ->assertSee('X-Import-Progress', false)
            ->assertSee('data-preflight-submit', false)
            ->assertSee('disabled', false);
    }

    public function test_server_path_preflight_review_apply_and_duplicate_rejection(): void
    {
        $admin = $this->user(Role::SUPER_ADMIN);
        $root = $this->source('path-post');

        $response = $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.preflight'), [
            'source_type' => ImportBatch::SOURCE_PATH,
            'source_path' => $root,
        ]);
        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('admin.cms.imports.review', $batch));

        $this->assertSame(ImportBatch::MODE_DRY_RUN, $batch->mode);
        $this->assertSame(ImportBatch::STATUS_COMPLETED, $batch->status);
        $this->assertSame(ImportBatch::SOURCE_PATH, $batch->source_type);
        $this->assertSame($root, $batch->source_name);
        $this->assertDatabaseCount('cms_posts', 0);

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.review', $batch))
            ->assertOk()
            ->assertSee('预检与确认')
            ->assertSee('path-post')
            ->assertSee('确认导入 1 项')
            ->assertSee('data-hs-overlay="#import-apply-confirm-' . $batch->id . '"', false);

        $applyResponse = $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.apply', $batch));
        $applyBatch = ImportBatch::query()->where('mode', ImportBatch::MODE_APPLY)->firstOrFail();
        $applyResponse->assertRedirect(route('admin.cms.imports.show', $applyBatch));

        $this->assertSame($batch->id, $applyBatch->source_batch_id);
        $this->assertSame($admin->id, $applyBatch->user_id);
        $this->assertSame(ImportBatch::SOURCE_PATH, $applyBatch->source_type);
        $this->assertDatabaseHas('cms_posts', ['slug' => 'path-post']);
        $this->assertDatabaseHas('adminflow_audit_logs', ['action' => 'cms.import.batch', 'user_id' => $admin->id]);
        $this->assertDirectoryExists($root . '/content');

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.index'))
            ->assertOk()
            ->assertSee('新建导入')
            ->assertSee($root);
        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.show', $applyBatch))
            ->assertOk()
            ->assertSee('path-post');

        $this
            ->actingAs($admin, 'admin')
            ->post(route('admin.cms.imports.apply', $batch))
            ->assertRedirect(route('admin.cms.imports.show', $applyBatch))
            ->assertSessionHas('error', '该预检已执行导入，请勿重复提交。');
        $this->assertSame(1, ImportBatch::query()->where('mode', ImportBatch::MODE_APPLY)->count());
    }

    public function test_uploaded_zip_preflight_review_apply_cleans_temporary_source(): void
    {
        $admin = $this->user(Role::SUPER_ADMIN);
        $zip = $this->zip([
            'blog/content/posts/upload-post.md' => "---\ntitle: 上传导入文章\ndate: 2024-01-03T00:00:00+08:00\nslug: upload-post\n---\n上传正文",
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.preflight'), [
            'source_type' => ImportBatch::SOURCE_UPLOAD,
            'archive' => new UploadedFile($zip, 'hugo-upload.zip', 'application/zip', null, true),
        ]);
        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('admin.cms.imports.review', $batch));

        $this->assertSame(ImportBatch::SOURCE_UPLOAD, $batch->source_type);
        $this->assertSame('hugo-upload.zip', $batch->source_name);
        $this->assertDirectoryExists($batch->source_path . '/content');
        $this->assertDatabaseCount('cms_posts', 0);
        $sourceDirectory = $batch->source_path;

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.review', $batch))
            ->assertOk()
            ->assertSee('hugo-upload.zip')
            ->assertDontSee($sourceDirectory);

        $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.apply', $batch))->assertRedirect();
        $applyBatch = ImportBatch::query()->where('mode', ImportBatch::MODE_APPLY)->firstOrFail();
        $this->assertSame($batch->id, $applyBatch->source_batch_id);
        $this->assertSame('hugo-upload.zip', $applyBatch->source_name);
        $this->assertDatabaseHas('cms_posts', ['slug' => 'upload-post']);
        $this->assertDirectoryDoesNotExist($sourceDirectory);

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.index'))
            ->assertOk()
            ->assertSee('hugo-upload.zip')
            ->assertDontSee($sourceDirectory);
    }

    public function test_preflight_rejects_invalid_path_and_archive_inputs(): void
    {
        $admin = $this->user(Role::SUPER_ADMIN);

        foreach (['relative/path', '/missing/' . uniqid(), $this->sourceWithoutContent()] as $path) {
            $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.preflight'), [
                'source_type' => 'path',
                'source_path' => $path,
            ])->assertSessionHasErrors('source_path');
        }
        $this->assertSame(0, ImportBatch::query()->count());

        $missingContent = $this->zip(['posts/a.md' => 'body']);
        $this
            ->actingAs($admin, 'admin')
            ->post(route('admin.cms.imports.preflight'), [
                'source_type' => 'upload',
                'archive' => new UploadedFile($missingContent, 'missing.zip', 'application/zip', null, true),
            ])
            ->assertSessionHasErrors('archive');

        $notZip = storage_path('framework/testing/import-not-zip-' . uniqid() . '.txt');
        File::ensureDirectoryExists(dirname($notZip));
        File::put($notZip, 'plain text');
        $this->fixtures[] = $notZip;
        $this
            ->actingAs($admin, 'admin')
            ->post(route('admin.cms.imports.preflight'), [
                'source_type' => 'upload',
                'archive' => new UploadedFile($notZip, 'not.zip', 'text/plain', null, true),
            ])
            ->assertSessionHasErrors('archive');

        $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.preflight'), [
            'source_type' => 'upload',
        ])->assertSessionHasErrors('archive');

        $this->assertSame(0, ImportBatch::query()->count());
        $this->assertSame([], Storage::disk('local')->directories('cms/imports'));
    }

    public function test_review_rejects_wrong_mode_or_expired_source(): void
    {
        $admin = $this->user(Role::SUPER_ADMIN);
        $root = $this->source('expired-post');
        $batch = $this->batch(['source_path' => $root, 'source_name' => $root]);
        File::deleteDirectory($root);

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.review', $batch))
            ->assertRedirect(route('admin.cms.imports.create'))
            ->assertSessionHas('error');

        $apply = $this->batch(['mode' => ImportBatch::MODE_APPLY, 'source_path' => $root, 'source_name' => $root]);
        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.review', $apply))
            ->assertRedirect(route('admin.cms.imports.show', $apply))
            ->assertSessionHas('error');
    }

    public function test_report_filter_and_pagination_preserve_query(): void
    {
        $admin = $this->user(Role::SUPER_ADMIN);
        $root = $this->source('report-post');
        $report = [];
        foreach (range(1, 35) as $i) {
            $report[] = [
                'source_id' => 'posts/skipped-' . $i . '.md',
                'title' => 'Skip ' . $i,
                'action' => 'skipped',
                'slug' => 'skip-' . $i,
                'messages' => [],
            ];
        }
        foreach (range(1, 5) as $i) {
            $report[] = [
                'source_id' => 'posts/created-' . $i . '.md',
                'title' => 'New ' . $i,
                'action' => 'created',
                'slug' => 'new-' . $i,
                'messages' => [],
            ];
        }
        $batch = $this->batch([
            'source_path' => $root,
            'source_name' => $root,
            'report' => $report,
            'stats' => [
                'total' => 40,
                'created' => 5,
                'updated' => 0,
                'skipped' => 35,
                'conflict' => 0,
                'failed' => 0,
                'warnings' => 0,
                'categories' => 1,
                'tags' => 2,
                'media' => 0,
            ],
        ]);

        $response = $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.review', ['batch' => $batch, 'action' => 'skipped', 'page' => 2]))
            ->assertOk()
            ->assertSee('Skip 31')
            ->assertDontSee('New 1');
        $paginator = $response->viewData('report');
        $this->assertSame('skipped', $response->viewData('action'));
        $this->assertSame(35, $paginator->total());
        $this->assertSame(31, $paginator->firstItem());
        $this->assertSame(5, $paginator->count());
        $this->assertStringContainsString('action=skipped', $paginator->url(1));
        $this->assertStringContainsString('page=1', $paginator->url(1));

        $all = $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.imports.review', ['batch' => $batch, 'action' => 'invalid']))
            ->assertOk();
        $this->assertSame('all', $all->viewData('action'));
        $this->assertSame(40, $all->viewData('report')->total());
    }

    public function test_import_lock_blocks_preflight_and_apply_until_released(): void
    {
        $admin = $this->user(Role::SUPER_ADMIN);
        $root = $this->source('lock-post');
        $lock = Cache::lock('adminflow-cms:import-hugo', 1800);
        $this->assertTrue($lock->get());
        try {
            $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.preflight'), [
                'source_type' => 'path',
                'source_path' => $root,
            ])->assertSessionHasErrors('source_path');
        } finally {
            $lock->release();
        }
        $this->assertSame(0, ImportBatch::query()->count());

        $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.preflight'), [
            'source_type' => 'path',
            'source_path' => $root,
        ])->assertRedirect();
        $batch = ImportBatch::query()->latest('id')->firstOrFail();

        $applyLock = Cache::lock('adminflow-cms:import-hugo', 1800);
        $this->assertTrue($applyLock->get());
        try {
            $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.apply', $batch))->assertSessionHas('error');
        } finally {
            $applyLock->release();
        }
        $this->assertSame(0, ImportBatch::query()->where('mode', ImportBatch::MODE_APPLY)->count());

        $this->actingAs($admin, 'admin')->post(route('admin.cms.imports.apply', $batch))->assertRedirect();
        $this->assertSame(1, ImportBatch::query()->where('mode', ImportBatch::MODE_APPLY)->count());
    }

    private function user(Role $role): User
    {
        return User::query()->create([
            'name' => $role->value . '-import-ui',
            'email' => $role->value . '-' . uniqid() . '@import-ui.test',
            'password' => 'password',
            'role' => $role,
            'is_admin' => $role === Role::SUPER_ADMIN,
            'is_active' => true,
        ]);
    }

    private function source(string $slug): string
    {
        $root = storage_path('framework/testing/hugo-ui-' . uniqid());
        File::ensureDirectoryExists($root . '/content/posts');
        File::put(
            $root . '/content/posts/' . $slug . '.md',
            "---\ntitle: 导入测试文章 {$slug}\ndate: 2024-01-02T03:04:05+08:00\nslug: {$slug}\n---\n正文内容",
        );
        $this->fixtures[] = $root;

        return $root;
    }

    private function sourceWithoutContent(): string
    {
        $root = storage_path('framework/testing/hugo-ui-empty-' . uniqid());
        File::ensureDirectoryExists($root);
        $this->fixtures[] = $root;

        return $root;
    }

    /**
     * @param array<string, string> $entries
     */
    private function zip(array $entries): string
    {
        $path = storage_path('framework/testing/import-ui-' . uniqid() . '.zip');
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
     * @param array<string, mixed> $overrides
     */
    private function batch(array $overrides = []): ImportBatch
    {
        return ImportBatch::query()->create(array_merge([
            'mode' => ImportBatch::MODE_DRY_RUN,
            'status' => ImportBatch::STATUS_COMPLETED,
            'source_path' => '/tmp/hugo',
            'source_type' => ImportBatch::SOURCE_PATH,
            'source_name' => '/tmp/hugo',
            'stats' => ['total' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'conflict' => 0, 'failed' => 0],
            'report' => [],
            'started_at' => now(),
            'finished_at' => now(),
        ], $overrides));
    }
}
