<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\MediaImage;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Services\MarkdownService;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\AuditLog;
use AdminFlow\Core\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_uploads_and_deletes_a_public_original_and_thumbnail(): void
    {
        $disk = Storage::fake('local');
        $admin = $this->user(Role::SUPER_ADMIN);
        $this->actingAs($admin, 'admin');

        $file = UploadedFile::fake()->image('ridge.png', 640, 400);
        $contents = $file->getContent();
        $uploaded = $this->post(
            route('admin.cms.media.store'),
            ['image' => $file],
            ['Accept' => 'application/json'],
        )->assertCreated();

        $image = MediaImage::query()->sole();
        $uploaded->assertExactJson(['url' => $image->url(), 'markdown' => $image->markdown(), 'reused' => false]);
        $this->assertSame('[', $image->markdown()[1]);
        $this->assertStringContainsString('](/media/' . $image->id . '.png)', $image->markdown());
        $this->assertSame(640, $image->width);
        $this->assertSame(400, $image->height);
        $disk->assertExists([$image->originalPath(), $image->thumbnailPath()]);
        $thumbnail = getimagesizefromstring($disk->get($image->thumbnailPath()));
        $this->assertSame([320, 200], array_slice($thumbnail, 0, 2));

        $this->app['auth']->guard('admin')->logout();
        $original = $this
            ->get($image->url())
            ->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertHeader('x-content-type-options', 'nosniff');
        $this->assertSame($contents, $original->streamedContent());
        $preview = $this->get($image->thumbnailUrl())->assertOk()->assertHeader('content-type', 'image/webp');
        $this->assertSame($disk->get($image->thumbnailPath()), $preview->streamedContent());

        // 旧的无扩展名 URL 永久跳转到带扩展名的新 URL。
        $this->assertSame(
            $image->url(),
            $this
                ->get(route('cms.media.original.legacy', $image->id))
                ->assertMovedPermanently()
                ->headers->get('Location'),
        );
        $this->assertSame(
            $image->thumbnailUrl(),
            $this
                ->get(route('cms.media.thumbnail.legacy', $image->id))
                ->assertMovedPermanently()
                ->headers->get('Location'),
        );

        $this->actingAs($admin, 'admin');
        $this
            ->delete(route('admin.cms.media.destroy', $image->id), [], ['HX-Request' => 'true'])
            ->assertOk()
            ->assertHeader('HX-Reswap', 'none');
        $this->assertModelMissing($image);
        $disk->assertMissing([$image->originalPath(), $image->thumbnailPath()]);
        $this->get($image->url())->assertNotFound();
        $this->get(route('cms.media.original.legacy', $image->id))->assertNotFound();

        $this->assertSame(
            ['cms.media.upload', 'cms.media.delete'],
            AuditLog::query()->where('target_id', $image->id)->orderBy('id')->pluck('action')->all(),
        );
    }

    public function test_invalid_or_oversized_images_never_reach_storage(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs($this->user(Role::SUPER_ADMIN), 'admin');
        $url = route('admin.cms.media.store');

        $this
            ->post(
                $url,
                [
                    'image' => UploadedFile::fake()->createWithContent('spoof.png', 'not an image'),
                ],
                ['HX-Request' => 'true'],
            )
            ->assertUnprocessable()
            ->assertSee('请选择有效的');
        config(['adminflow-cms.media.max_pixels' => 99]);
        $this
            ->post($url, ['image' => UploadedFile::fake()->image('wide.png', 10, 10)], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertDatabaseEmpty('cms_media');
        $this->assertSame([], $disk->allFiles());
    }

    public function test_default_workbench_switches_to_grid_and_counts_existing_references(): void
    {
        $disk = Storage::fake('local');
        $admin = $this->user(Role::SUPER_ADMIN);
        $this->actingAs($admin, 'admin');
        $this->post(route('admin.cms.media.store'), [
            'image' => UploadedFile::fake()->image('mountain.png'),
        ])->assertRedirect();
        $image = MediaImage::query()->sole();
        $markdown = $image->markdown() . "\n\n" . $image->markdown();
        Post::query()->create([
            'user_id' => $admin->id,
            'title' => '示例文章',
            'slug' => 'media-example',
            'type' => 'post',
            'status' => 'draft',
            'body_markdown' => $markdown,
            'body_html' => app(MarkdownService::class)->render($markdown),
            'cover_image_url' => $image->url(),
        ]);

        $index = route('admin.cms.media.index');
        $this->get($index)->assertOk()->assertSee('data-media-upload-form', false)->assertSee('1 篇引用');
        $this
            ->get(route('admin.cms.media.index', ['view' => 'grid', 'search' => 'mountain']), ['HX-Request' => 'true'])
            ->assertOk()
            ->assertSee('id="media-panel"', false)
            ->assertSee('aria-label="所选图片详情"', false)
            ->assertSee('1 篇引用')
            ->assertDontSee('<html', false);
        $this
            ->get(route('admin.cms.media.index', ['view' => 'grid', 'search' => 'not-found']))
            ->assertOk()
            ->assertSee('没有匹配的图片。');
        $this->get(route('admin.cms.media.show', $image->id), [
            'HX-Request' => 'true',
        ])->assertOk()->assertSee('复制 Markdown');
        $disk->deleteDirectory($image->storageDirectory());
    }

    public function test_only_super_admin_can_upload_or_delete_but_editors_can_choose_images(): void
    {
        $index = route('admin.cms.media.index');
        $this->get($index)->assertRedirect();
        $this->actingAs($this->user(Role::VIEWER), 'admin');
        $this->get($index)->assertForbidden();

        $this->actingAs($this->user(Role::EDITOR), 'admin');
        $this->get($index)->assertOk()->assertDontSee('data-media-upload-form', false);
        $this->get(route('admin.cms.media.picker'))->assertOk();
        $this->post(route('admin.cms.media.store'))->assertForbidden();
        $this->delete(route('admin.cms.media.destroy', '01900000-0000-7000-8000-000000000001'))->assertForbidden();
    }

    public function test_upload_reuses_identical_bytes_under_a_different_name(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs($this->user(Role::SUPER_ADMIN), 'admin');
        $url = route('admin.cms.media.store');
        $file = UploadedFile::fake()->image('original.png', 24, 16);
        $contents = $file->getContent();
        $headers = ['Accept' => 'application/json'];

        $created = $this->post($url, ['image' => $file], $headers)->assertCreated();
        $image = MediaImage::query()->sole();
        $this->assertSame(hash('sha256', $contents), $image->sha256);
        $this
            ->post(
                $url,
                [
                    'image' => UploadedFile::fake()->createWithContent('renamed.png', $contents),
                ],
                $headers,
            )
            ->assertOk()
            ->assertJsonPath('url', $created->json('url'))
            ->assertJsonPath('markdown', $created->json('markdown'))
            ->assertJsonPath('reused', true);

        $response = $this->post(
            $url,
            [
                'image' => UploadedFile::fake()->createWithContent('renamed-again.png', $contents),
            ],
            ['HX-Request' => 'true'],
        )->assertOk();
        $event = json_decode($response->headers->get('HX-Trigger'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('已复用媒体库中的图片', $event['showToast']['message']);
        $this->assertDatabaseCount('cms_media', 1);
        $disk->assertExists([$image->originalPath(), $image->thumbnailPath()]);
        $this->assertCount(2, $disk->allFiles());
        $this->assertSame(1, AuditLog::query()->where('action', 'cms.media.upload')->count());

        $this
            ->post($url, ['image' => UploadedFile::fake()->image('original.png', 25, 16)], $headers)
            ->assertCreated()
            ->assertJsonPath('reused', false);
        $this->assertDatabaseCount('cms_media', 2);
        $this->assertCount(4, $disk->allFiles());
        $disk->deleteDirectory('cms/media');
    }

    public function test_upload_cleans_staged_files_when_another_insert_wins_after_lookup(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs($this->user(Role::SUPER_ADMIN), 'admin');
        $file = UploadedFile::fake()->image('later.png', 20, 20);
        $contents = $file->getContent();
        $digest = hash('sha256', $contents);
        $winner = null;
        DB::listen(static function (QueryExecuted $query) use (&$winner, $disk, $contents, $digest): void {
            if ($winner !== null || $query->bindings !== [$digest] || !str_starts_with($query->sql, 'select')) {
                return;
            }

            // 数据库已返回空查询结果，此时写入同一哈希，模拟另一请求刚刚完成提交。
            $winner = new MediaImage([
                'original_name' => 'first.png',
                'mime_type' => 'image/png',
                'width' => 20,
                'height' => 20,
                'size_bytes' => strlen($contents),
            ]);
            $winner->sha256 = $digest;
            $winner->saveOrFail();
            $disk->put($winner->originalPath(), $contents);
            $disk->put($winner->thumbnailPath(), $contents);
        });

        $response = $this
            ->post(
                route('admin.cms.media.store'),
                ['image' => $file],
                [
                    'Accept' => 'application/json',
                ],
            )
            ->assertOk()
            ->assertJsonPath('reused', true);
        $this->assertInstanceOf(MediaImage::class, $winner);
        $response->assertJsonPath('url', $winner->url());
        $this->assertDatabaseCount('cms_media', 1);
        $this->assertEqualsCanonicalizing([$winner->originalPath(), $winner->thumbnailPath()], $disk->allFiles());
        $disk->deleteDirectory('cms/media');
    }

    public function test_backfill_preserves_legacy_urls_and_promotes_a_copy_after_deletion(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs($this->user(Role::SUPER_ADMIN), 'admin');
        $contents = UploadedFile::fake()->image('legacy.png', 20, 20)->getContent();
        $attributes = [
            'mime_type' => 'image/png',
            'width' => 20,
            'height' => 20,
            'size_bytes' => strlen($contents),
        ];
        $first = MediaImage::query()->create($attributes + ['original_name' => 'first.png']);
        $copy = MediaImage::query()->create($attributes + ['original_name' => 'copy.png']);
        $disk->put($first->originalPath(), $contents);
        $disk->put($copy->originalPath(), $contents);
        $digest = hash('sha256', $contents);

        $this->artisan('adminflow:media-backfill-hashes')->assertSuccessful();
        $this->artisan('adminflow:media-backfill-hashes')->assertSuccessful();
        $this->assertSame($digest, $first->refresh()->sha256);
        $this->assertNull($copy->refresh()->sha256);
        $this->assertSame($digest, $copy->legacy_sha256);
        $this->assertSame($contents, $this->get($first->url())->assertOk()->streamedContent());
        $this->assertSame($contents, $this->get($copy->url())->assertOk()->streamedContent());

        $this->delete(route('admin.cms.media.destroy', $first->id))->assertRedirect();
        $this->assertSame($digest, $copy->refresh()->sha256);
        $this->assertNull($copy->legacy_sha256);
        $this->get($first->url())->assertNotFound();
        $this
            ->post(
                route('admin.cms.media.store'),
                [
                    'image' => UploadedFile::fake()->createWithContent('same.png', $contents),
                ],
                ['Accept' => 'application/json'],
            )
            ->assertOk()
            ->assertJsonPath('url', $copy->url());
        $this->assertSame($contents, $this->get($copy->url())->assertOk()->streamedContent());
        $disk->deleteDirectory('cms/media');
    }

    public function test_backfill_preserves_records_when_the_original_is_missing(): void
    {
        Storage::fake('local');
        $image = MediaImage::query()->create([
            'original_name' => 'missing.png',
            'mime_type' => 'image/png',
            'width' => 20,
            'height' => 20,
            'size_bytes' => 12,
        ]);

        $this->artisan('adminflow:media-backfill-hashes')->assertFailed();
        $this->assertNull($image->refresh()->sha256);
        $this->assertModelExists($image);
    }

    public function test_existing_media_uses_its_saved_disk_after_the_upload_default_changes(): void
    {
        $local = Storage::fake('local');
        $secondary = Storage::fake('secondary');
        $this->actingAs($this->user(Role::SUPER_ADMIN), 'admin');
        $upload = route('admin.cms.media.store');
        $json = ['Accept' => 'application/json'];
        $file = UploadedFile::fake()->image('local.png', 30, 20);
        $contents = $file->getContent();

        $this->post($upload, ['image' => $file], $json)->assertCreated();
        $existing = MediaImage::query()->sole();
        $this->assertSame('local', $existing->storage_disk);

        config(['adminflow-cms.media.disk' => 'secondary']);
        $this
            ->post(
                $upload,
                [
                    'image' => UploadedFile::fake()->createWithContent('local-renamed.png', $contents),
                ],
                $json,
            )
            ->assertOk()
            ->assertJsonPath('url', $existing->url())
            ->assertJsonPath('reused', true);
        $this
            ->post($upload, ['image' => UploadedFile::fake()->image('secondary.png', 31, 20)], $json)
            ->assertCreated()
            ->assertJsonPath('reused', false);
        $new = MediaImage::query()->where('storage_disk', 'secondary')->sole();

        $local->assertExists([$existing->originalPath(), $existing->thumbnailPath()]);
        $local->assertMissing($new->originalPath());
        $secondary->assertExists([$new->originalPath(), $new->thumbnailPath()]);
        $secondary->assertMissing($existing->originalPath());
        $this->assertSame($contents, $this->get($existing->url())->assertOk()->streamedContent());
        $this->assertSame(
            $local->get($existing->thumbnailPath()),
            $this->get($existing->thumbnailUrl())->assertOk()->streamedContent(),
        );

        config(['adminflow-cms.media.disk' => 'local']);
        $digest = $new->sha256;
        $new->sha256 = null;
        $new->saveOrFail();
        $this->artisan('adminflow:media-backfill-hashes')->assertSuccessful();
        $this->assertSame($digest, $new->refresh()->sha256);
        $this->assertSame(
            $secondary->get($new->originalPath()),
            $this->get($new->url())->assertOk()->streamedContent(),
        );
        $this->assertSame(
            $secondary->get($new->thumbnailPath()),
            $this->get($new->thumbnailUrl())->assertOk()->streamedContent(),
        );
        $this->delete(route('admin.cms.media.destroy', $new->id))->assertRedirect();
        $secondary->assertMissing([$new->originalPath(), $new->thumbnailPath()]);

        config(['adminflow-cms.media.disk' => 'secondary']);
        $this->delete(route('admin.cms.media.destroy', $existing->id))->assertRedirect();
        $local->assertMissing([$existing->originalPath(), $existing->thumbnailPath()]);
    }

    private function user(Role $role): User
    {
        return User::query()->create([
            'name' => $role->value,
            'email' => $role->value . '@example.test',
            'password' => 'media-test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
