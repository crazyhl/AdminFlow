<?php

namespace Tests\Feature;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\NavigationItem;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class FrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_queries_site_settings_once(): void
    {
        \Illuminate\Support\Facades\DB::enableQueryLog();
        $this->get(route('cms.home'))->assertOk();
        $queries = \Illuminate\Support\Facades\DB::getQueryLog();
        \Illuminate\Support\Facades\DB::disableQueryLog();
        $this->assertCount(1, array_filter($queries, static fn(array $row): bool => str_contains(
            $row['query'],
            'cms_site_settings',
        )));
    }

    public function test_slug_batches_preserve_first_available_suffix(): void
    {
        foreach (['demo', 'demo-1', 'demo-2', 'demo-4'] as $slug) {
            $this->makePost(['slug' => $slug]);
        }
        $this->assertSame('demo-3', app(\AdminFlow\CMS\Services\PostSlugService::class)->generate('Demo'));
    }

    public function test_home_uses_default_profile_theme_and_switches_to_reading(): void
    {
        $this->makePost(['title' => '首页已发布文章']);

        $this
            ->get(route('cms.home'))
            ->assertOk()
            ->assertViewIs('adminflow-cms::themes.profile.home')
            ->assertSee('首页已发布文章');

        SiteSettings::current()->update(['frontend_theme' => SiteSettings::THEME_READING]);

        $this
            ->get(route('cms.home'))
            ->assertOk()
            ->assertViewIs('adminflow-cms::themes.reading.home')
            ->assertSee('首页已发布文章');
    }

    public function test_home_lists_only_published_posts_with_pinned_first(): void
    {
        $pinned = $this->makePost([
            'title' => '置顶旧文章',
            'slug' => 'pinned-old-post',
            'is_pinned' => true,
            'published_at' => now()->subDays(10),
        ]);
        $newest = $this->makePost([
            'title' => '最新公开文章',
            'slug' => 'newest-public-post',
            'published_at' => now()->subDay(),
        ]);
        $this->makePost([
            'title' => '草稿不可见',
            'slug' => 'draft-hidden-post',
            'status' => 'draft',
            'published_at' => null,
        ]);
        $this->makePost(['title' => '撤回不可见', 'slug' => 'archived-hidden-post', 'status' => 'archived']);
        $this->makePost([
            'title' => '未来文章不可见',
            'slug' => 'future-hidden-post',
            'published_at' => now()->addDay(),
        ]);

        $response = $this->get(route('cms.home'))->assertOk();

        $this->assertSame(
            [$pinned->slug, $newest->slug],
            collect($response->viewData('posts')->items())->pluck('slug')->all(),
        );
        $response->assertDontSee('草稿不可见')->assertDontSee('撤回不可见')->assertDontSee('未来文章不可见');
    }

    public function test_reading_home_shows_category_once_and_cover_uses_published_total(): void
    {
        $category = $this->makeTerm('category', '唯一分类', 'unique-category');
        $this->makePost([
            'title' => '阅读室封面文章',
            'slug' => 'reading-cover-post',
            'category_id' => $category->id,
        ]);
        SiteSettings::current()->update(['frontend_theme' => SiteSettings::THEME_READING]);

        $response = $this->get(route('cms.home'))->assertOk();
        $response->assertDontSee('<span>唯一分类</span>', false);
        $response->assertSeeInOrder(['分类', '唯一分类'])->assertSee('第 1 篇文章封面')->assertSee('>01<', false);
    }

    public function test_reading_home_prefers_cover_image_when_latest_post_has_one(): void
    {
        SiteSettings::current()->update(['frontend_theme' => SiteSettings::THEME_READING]);
        $this->makePost([
            'title' => '带封面图的文章',
            'slug' => 'cover-image-post',
            'cover_image_url' => 'https://example.test/cover.jpg',
        ]);

        $this
            ->get(route('cms.home'))
            ->assertOk()
            ->assertSee('https://example.test/cover.jpg')
            ->assertSee('cover-media', false)
            ->assertDontSee('READING ROOM');
    }

    public function test_article_pagination_renders_numbered_page_links(): void
    {
        foreach (range(1, 9) as $index) {
            $this->makePost([
                'title' => '分页链接文章 ' . $index,
                'slug' => 'pagination-link-post-' . $index,
                'published_at' => now()->subMinutes($index),
            ]);
        }

        $first = $this->get(route('cms.home'))->assertOk();
        $first->assertSee('aria-current="page"', false)->assertSee('?page=2', false)->assertSee('下一页');

        $second = $this->get(route('cms.home', ['page' => 2]))->assertOk();
        $second->assertSee('?page=1', false)->assertSee('上一页');
    }

    public function test_post_and_page_routes_enforce_type_and_publication(): void
    {
        $post = $this->makePost(['title' => '公开文章详情', 'slug' => 'public-post-detail']);
        $page = $this->makePost([
            'title' => '公开独立页面',
            'slug' => 'public-page-detail',
            'type' => 'page',
        ]);
        $draft = $this->makePost([
            'title' => '草稿详情不可见',
            'slug' => 'draft-detail-hidden',
            'status' => 'draft',
            'published_at' => null,
        ]);
        $future = $this->makePost([
            'title' => '未来详情不可见',
            'slug' => 'future-detail-hidden',
            'published_at' => now()->addDay(),
        ]);

        $this
            ->get(route('cms.posts.show', $post))
            ->assertOk()
            ->assertViewIs('adminflow-cms::themes.profile.post')
            ->assertSee('公开文章详情');
        $this->get(route('cms.pages.show', $page))->assertOk()->assertSee('公开独立页面');
        $this->get(route('cms.posts.show', $page))->assertNotFound();
        $this->get(route('cms.pages.show', $post))->assertNotFound();
        $this->get(route('cms.posts.show', $draft))->assertNotFound();
        $this->get(route('cms.posts.show', $future))->assertNotFound();
    }

    public function test_taxonomy_and_archive_only_show_published_posts(): void
    {
        $category = $this->makeTerm('category', 'Laravel', 'laravel');
        $tag = $this->makeTerm('tag', 'HTMX', 'htmx');
        $published = $this->makePost([
            'title' => '分类公开文章',
            'slug' => 'category-public-post',
            'category_id' => $category->id,
        ]);
        $published->tags()->attach($tag);
        $draft = $this->makePost([
            'title' => '分类草稿文章',
            'slug' => 'category-draft-post',
            'status' => 'draft',
            'published_at' => null,
            'category_id' => $category->id,
        ]);
        $draft->tags()->attach($tag);

        $this
            ->get(route('cms.categories.show', $category))
            ->assertOk()
            ->assertViewIs('adminflow-cms::themes.profile.taxonomy')
            ->assertSee('分类公开文章')
            ->assertDontSee('分类草稿文章');
        $this->get(route('cms.tags.show', $tag))->assertOk()->assertSee('分类公开文章')->assertDontSee('分类草稿文章');
        $this->get(route('cms.categories.show', $tag))->assertNotFound();
        $this->get(route('cms.tags.show', $category))->assertNotFound();

        $this
            ->get(route('cms.archive'))
            ->assertOk()
            ->assertViewIs('adminflow-cms::themes.profile.archive')
            ->assertSee('分类公开文章')
            ->assertDontSee('分类草稿文章');
    }

    public function test_navigation_only_renders_enabled_items_with_public_targets(): void
    {
        $published = $this->makePost(['title' => '导航公开页面', 'slug' => 'navigation-public-page', 'type' => 'page']);
        $draft = $this->makePost([
            'title' => '导航草稿页面',
            'slug' => 'navigation-draft-page',
            'type' => 'page',
            'status' => 'draft',
            'published_at' => null,
        ]);
        NavigationItem::query()->forceCreate([
            'label' => '公开导航',
            'post_id' => $published->id,
            'position' => 1,
            'is_enabled' => true,
        ]);
        NavigationItem::query()->forceCreate([
            'label' => '草稿导航',
            'post_id' => $draft->id,
            'position' => 2,
            'is_enabled' => true,
        ]);
        NavigationItem::query()->forceCreate([
            'label' => '停用导航',
            'external_url' => 'https://example.org',
            'position' => 3,
            'is_enabled' => false,
        ]);

        $response = $this->get(route('cms.home'))->assertOk();

        $response->assertSee('公开导航')->assertDontSee('草稿导航')->assertDontSee('停用导航');
        $this->assertSame(['公开导航'], collect($response->viewData('navigation'))->pluck('label')->all());
    }

    public function test_rss_and_sitemap_exclude_unpublished_content(): void
    {
        $published = $this->makePost(['title' => 'RSS 公开文章', 'slug' => 'rss-public-post']);
        $page = $this->makePost([
            'title' => '站点地图公开页面',
            'slug' => 'sitemap-public-page',
            'type' => 'page',
        ]);
        $category = $this->makeTerm('category', 'RSS 分类', 'rss-category');
        $tag = $this->makeTerm('tag', 'RSS 标签', 'rss-tag');
        $published->update(['category_id' => $category->id]);
        $published->tags()->attach($tag);
        $draft = $this->makePost([
            'title' => 'RSS 草稿不可见',
            'slug' => 'rss-draft-hidden',
            'status' => 'draft',
            'published_at' => null,
            'category_id' => $category->id,
        ]);
        $draft->tags()->attach($tag);

        $feed = $this->get(route('cms.feed'))->assertOk();
        $this->assertStringContainsString('application/rss+xml', (string) $feed->headers->get('Content-Type'));
        $feed->assertSee('RSS 公开文章')->assertDontSee('RSS 草稿不可见');
        $this->assertStringContainsString(route('cms.posts.show', $published), (string) $feed->getContent());

        $sitemap = $this->get(route('cms.sitemap'))->assertOk();
        $this->assertStringContainsString('application/xml', (string) $sitemap->headers->get('Content-Type'));
        $sitemap
            ->assertSee(route('cms.posts.show', $published))
            ->assertSee(route('cms.pages.show', $page))
            ->assertSee(route('cms.categories.show', $category))
            ->assertSee(route('cms.tags.show', $tag))
            ->assertDontSee('RSS 草稿不可见');
    }

    public function test_post_page_renders_public_comments_without_private_fields(): void
    {
        $post = $this->makePost(['title' => '公开评论文章', 'slug' => 'frontend-comment-post']);
        Comment::query()->create([
            'post_id' => $post->id,
            'nickname' => '公开评论者',
            'email' => 'private-frontend@example.test',
            'body' => '公开评论正文',
            'status' => CommentStatus::APPROVED,
        ]);
        Comment::query()->create([
            'post_id' => $post->id,
            'nickname' => '待审评论者',
            'body' => '前台待审隐藏正文',
            'status' => CommentStatus::PENDING,
        ]);

        $this
            ->get(route('cms.posts.show', $post))
            ->assertOk()
            ->assertSee('公开评论正文')
            ->assertSee('公开评论者')
            ->assertDontSee('前台待审隐藏正文')
            ->assertDontSee('private-frontend@example.test')
            ->assertSee('id="comments-section"', false);
    }

    private function makeTerm(string $kind, string $name, string $slug): TaxonomyTerm
    {
        return TaxonomyTerm::query()->create(['kind' => $kind, 'name' => $name, 'slug' => $slug]);
    }

    private function makePost(array $overrides = []): Post
    {
        $admin = User::query()->firstOrCreate(['email' => 'frontend-owner@example.test'], [
            'name' => '前台内容作者',
            'password' => 'FrontendTestPassword2026',
            'role' => Role::SUPER_ADMIN,
            'is_admin' => true,
            'is_active' => true,
        ]);

        return Post::query()->create(array_merge([
            'user_id' => $admin->id,
            'title' => '前台测试文章',
            'slug' => 'frontend-post-' . Str::lower(Str::random(10)),
            'summary' => '前台测试摘要',
            'body_markdown' => '## 小标题' . "\n\n" . '这是**正文**内容。',
            'body_html' => '<h2>小标题</h2><p>这是<strong>正文</strong>内容。</p>',
            'type' => 'post',
            'status' => 'published',
            'published_at' => now(),
            'allow_comments' => true,
        ], $overrides));
    }
}
