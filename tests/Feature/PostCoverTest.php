<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\MediaImage;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\CMS\Services\MediaReferences;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PostCoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_form_and_media_picker_expose_cover_controls(): void
    {
        $admin = $this->admin();
        $media = $this->media('cover-form.png');

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.posts.create'))
            ->assertOk()
            ->assertSee('data-post-cover', false)
            ->assertSee('data-cover-media-id', false)
            ->assertSee('data-cover-focus-x', false)
            ->assertSee('data-cover-focus-y', false)
            ->assertSee('data-cover-remove', false)
            ->assertSee('post-cover-picker', false);

        $this
            ->get(route('admin.cms.media.picker', ['mode' => 'cover']))
            ->assertOk()
            ->assertSee('data-cover-pick', false)
            ->assertSee('data-cover-id="' . $media->id . '"', false)
            ->assertSee('设为封面');
    }

    public function test_create_post_with_media_cover_persists_focus_and_clears_legacy_url(): void
    {
        $admin = $this->admin();
        $media = $this->media('cover-create.png');

        $this->actingAs($admin, 'admin')->post(route('admin.cms.posts.store'), [
            'title' => '媒体封面创建测试',
            'slug' => 'media-cover-create',
            'body_markdown' => '正文',
            'type' => 'post',
            'status' => 'draft',
            'cover_media_id' => $media->id,
            'cover_focus_x' => '20',
            'cover_focus_y' => '80',
            'cover_alt' => '创建封面说明',
            'cover_image_url' => 'https://legacy.example.test/cover.jpg',
            'is_pinned' => '0',
            'allow_comments' => '1',
        ])->assertRedirect();

        $post = Post::query()->where('slug', 'media-cover-create')->sole();
        $this->assertSame($media->id, $post->cover_media_id);
        $this->assertSame(20, $post->cover_focus_x);
        $this->assertSame(80, $post->cover_focus_y);
        $this->assertSame('创建封面说明', $post->cover_alt);
        $this->assertNull($post->cover_image_url);
    }

    public function test_update_preserves_legacy_cover_until_remove_cover_is_submitted(): void
    {
        $admin = $this->admin();
        $post = $this->publishedPost([
            'title' => '旧 URL 封面文章',
            'slug' => 'legacy-cover-post',
            'cover_image_url' => 'https://legacy.example.test/old-cover.jpg',
            'cover_focus_x' => 35,
            'cover_focus_y' => 65,
            'cover_alt' => '旧封面说明',
        ]);

        $this
            ->actingAs($admin, 'admin')
            ->put(route('admin.cms.posts.update', $post), [
                'title' => $post->title,
                'slug' => $post->slug,
                'body_markdown' => $post->body_markdown,
                'type' => 'post',
                'status' => 'published',
                'published_at' => $post->published_at?->format('Y-m-d H:i'),
                'cover_media_id' => '',
                'cover_focus_x' => '35',
                'cover_focus_y' => '65',
                'cover_alt' => '旧封面说明',
                'remove_cover' => '0',
                'lock_version' => $post->lock_version,
            ])
            ->assertRedirect();

        $post->refresh();
        $this->assertSame('https://legacy.example.test/old-cover.jpg', $post->cover_image_url);
        $this->assertSame(35, $post->cover_focus_x);

        $this->put(route('admin.cms.posts.update', $post), [
            'title' => $post->title,
            'slug' => $post->slug,
            'body_markdown' => $post->body_markdown,
            'type' => 'post',
            'status' => 'published',
            'published_at' => $post->published_at?->format('Y-m-d H:i'),
            'cover_media_id' => '',
            'cover_focus_x' => '35',
            'cover_focus_y' => '65',
            'cover_alt' => '旧封面说明',
            'remove_cover' => '1',
            'lock_version' => $post->lock_version,
        ])->assertRedirect();

        $post->refresh();
        $this->assertNull($post->cover_media_id);
        $this->assertNull($post->cover_image_url);
        $this->assertSame(50, $post->cover_focus_x);
        $this->assertSame(50, $post->cover_focus_y);
        $this->assertNull($post->cover_alt);
    }

    public function test_media_migration_indexes_existing_posts_without_changing_them(): void
    {
        $image = $this->media('existing.png');
        $post = Post::withoutEvents(fn() => $this->publishedPost([
            'body_html' => '<img src="' . $image->url() . '">',
        ]));
        $this->assertDatabaseMissing('cms_post_media', ['post_id' => $post->id]);
        $before = $post->fresh()->getAttributes();
        $migration = require base_path(
            'packages/cms/database/migrations/2026_12_14_000001_create_cms_post_media_table.php',
        );
        $migration->backfill();
        $this->assertDatabaseHas('cms_post_media', ['post_id' => $post->id, 'media_id' => $image->id]);
        $this->assertSame($before, $post->fresh()->getAttributes());
    }

    public function test_media_index_deduplicates_and_tracks_content_changes(): void
    {
        $image = $this->media('index.png');
        $post = $this->publishedPost([
            'cover_media_id' => $image->id,
            'body_html' => '<img src="' . $image->thumbnailUrl() . '"><a href="' . $image->url() . '">图片</a>',
        ]);
        $references = app(MediaReferences::class);
        $this->assertSame(1, $references->referenceCounts([$image])[$image->id]);
        $post->update(['cover_media_id' => null]);
        $this->assertSame(1, $references->referenceCounts([$image])[$image->id]);
        $post->update(['body_html' => '<p>无图</p>']);
        $this->assertSame(0, $references->referenceCounts([$image])[$image->id]);
        $post->update(['cover_image_url' => $image->url()]);
        $this->assertSame(1, $references->referenceCounts([$image])[$image->id]);
        $post->delete();
        $this->assertSame(0, $references->referenceCounts([$image])[$image->id]);
    }

    public function test_media_deletion_nulls_post_cover_reference_and_counts_as_reference(): void
    {
        $admin = $this->admin();
        $media = $this->media('cover-delete.png');
        $post = $this->publishedPost([
            'title' => '删除媒体封面',
            'slug' => 'delete-media-cover',
            'cover_media_id' => $media->id,
        ]);

        $this->assertSame(1, app(MediaReferences::class)->referenceCounts([$media])[$media->id] ?? 0);

        $media->delete();

        $this->assertNull($post->fresh()->cover_media_id);
    }

    public function test_themes_use_distinct_list_cover_defaults_and_hide_detail_covers(): void
    {
        $admin = $this->admin();
        $media = $this->media('cover-list.png');
        $withCover = $this->publishedPost([
            'title' => '有封面列表文章',
            'slug' => 'cover-list-post',
            'category_id' => $this->category()->id,
            'cover_media_id' => $media->id,
            'cover_focus_x' => 25,
            'cover_focus_y' => 75,
            'cover_alt' => '列表封面说明',
        ]);
        $withoutCover = $this->publishedPost([
            'title' => '无封面列表文章',
            'slug' => 'no-cover-list-post',
            'published_at' => now()->subMinute(),
        ]);

        SiteSettings::current()->update(['frontend_theme' => SiteSettings::THEME_PROFILE]);
        $this
            ->get(route('cms.home'))
            ->assertOk()
            ->assertSee($media->thumbnailUrl())
            ->assertSee('object-position: 25% 75%', false)
            ->assertSee('alt="列表封面说明"', false)
            ->assertSee('default-cover-profile.webp')
            ->assertDontSee('default-cover-reading.webp');

        $this
            ->get(route('cms.posts.show', $withCover))
            ->assertOk()
            ->assertDontSee('class="post-cover"', false)
            ->assertDontSee('src="' . $media->url() . '"', false);

        $this->get(route('cms.posts.show', $withoutCover))->assertOk()->assertDontSee('class="post-cover"', false);

        SiteSettings::current()->update(['frontend_theme' => SiteSettings::THEME_READING]);
        $this
            ->get(route('cms.home'))
            ->assertOk()
            ->assertSee($media->thumbnailUrl())
            ->assertSee('object-position: 25% 75%', false)
            ->assertSee('default-cover-reading.webp')
            ->assertDontSee('default-cover-profile.webp');

        $this
            ->get(route('cms.posts.show', $withCover))
            ->assertOk()
            ->assertDontSee('class="post-cover"', false)
            ->assertDontSee('src="' . $media->url() . '"', false);

        $this->get(route('cms.posts.show', $withoutCover))->assertOk()->assertDontSee('class="post-cover"', false);

        $this->get(route('cms.home'))->assertOk()->assertSee($media->url())->assertSee('cover-media', false);
    }

    public function test_cover_position_clamps_out_of_range_values(): void
    {
        $post = new Post([
            'cover_focus_x' => 120,
            'cover_focus_y' => -20,
            'cover_alt' => '',
            'title' => '焦点边界',
        ]);

        $this->assertSame('100% 0%', $post->coverPosition());
        $this->assertSame('焦点边界', $post->coverAlt());
    }

    private function admin(): User
    {
        return User::query()->create([
            'name' => '封面测试管理员',
            'email' => 'cover-admin@example.test',
            'password' => 'CoverAdmin2026',
            'role' => Role::SUPER_ADMIN,
            'is_admin' => true,
            'is_active' => true,
        ]);
    }

    private function media(string $name): MediaImage
    {
        return MediaImage::query()->create([
            'original_name' => $name,
            'mime_type' => 'image/png',
            'width' => 1200,
            'height' => 800,
            'size_bytes' => 1024,
        ]);
    }

    private function category(): \AdminFlow\CMS\Models\TaxonomyTerm
    {
        return \AdminFlow\CMS\Models\TaxonomyTerm::query()->create([
            'kind' => 'category',
            'name' => '封面分类',
            'slug' => 'cover-category',
        ]);
    }

    private function publishedPost(array $overrides = []): Post
    {
        $admin = User::query()->firstOrCreate(['email' => 'cover-owner@example.test'], [
            'name' => '封面文章作者',
            'password' => 'CoverOwner2026',
            'role' => Role::SUPER_ADMIN,
            'is_admin' => true,
            'is_active' => true,
        ]);

        return Post::query()->create(array_merge([
            'user_id' => $admin->id,
            'title' => '封面文章',
            'slug' => 'cover-post-' . strtolower(str()->random(8)),
            'body_markdown' => '封面正文',
            'body_html' => '<p>封面正文</p>',
            'type' => 'post',
            'status' => 'published',
            'published_at' => now(),
            'allow_comments' => true,
        ], $overrides));
    }
}
