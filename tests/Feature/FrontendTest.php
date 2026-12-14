<?php

namespace Tests\Feature;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\MediaImage;
use AdminFlow\CMS\Models\NavigationItem;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

final class FrontendTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([SiteSettings::THEME_PROFILE])]
    #[TestWith([SiteSettings::THEME_READING])]
    public function test_official_themes_do_not_query_during_rendering(string $theme): void
    {
        // 在首轮渲染时监听，避免二次渲染复用已经懒加载的关联而漏报。
        $queries = [];
        DB::listen(static function (QueryExecuted $query) use (&$queries): void {
            if (!view()->doneRendering()) {
                $queries[] = request()->path() . ' ' . $query->sql;
            }
        });

        SiteSettings::current()->update(['frontend_theme' => $theme]);
        $this->get(route('cms.home'))->assertOk()->assertViewIs("adminflow-cms::themes.{$theme}.home");
        $this->get(route('cms.archive'))->assertOk();
        $this->assertSame([], $queries, $theme);

        $category = $this->makeTerm('category', '分类一', 'first');
        $tag = $this->makeTerm('tag', '标签一', 'tag-one');
        $cover = MediaImage::query()->create([
            'original_name' => 'cover.png',
            'mime_type' => 'image/png',
            'size_bytes' => 32,
            'width' => 8,
            'height' => 8,
        ]);
        $post = $this->makePost(['category_id' => $category->id, 'cover_media_id' => $cover->id]);
        $post->tags()->attach($tag);
        $plain = $this->makePost(['summary' => null, 'body_html' => '<p>正文 &amp; 摘要</p>']);
        $page = $this->makePost(['type' => 'page']);
        NavigationItem::query()->forceCreate([
            'post_id' => $page->id,
            'label' => '独立页导航',
            'position' => 1,
            'is_enabled' => true,
        ]);
        $fields = ['post_id' => $post->id, 'nickname' => '读者', 'status' => CommentStatus::APPROVED];
        $root = Comment::query()->create($fields + ['body' => '评论']);
        Comment::query()->create($fields + ['body' => '子回复', 'parent_id' => $root->id, 'root_id' => $root->id]);

        $home = $this
            ->get(route('cms.home'))
            ->assertOk()
            ->assertSee('正文 & 摘要')
            ->assertSee(route('cms.pages.show', $page->slug))
            ->assertSee($cover->thumbnailUrl());
        $this->assertSame($theme === SiteSettings::THEME_READING, array_key_exists(
            'recentComments',
            $home->original->getData(),
        ));
        $this->get(route('cms.archive'))->assertOk()->assertSee($post->published_at->format('Y'));
        $this->get(route('cms.categories.show', $category))->assertOk();
        $this->get(route('cms.tags.show', $tag))->assertOk();
        $this->get(route('cms.posts.show', $post))->assertOk()->assertSee('标签一')->assertSee('分类一');
        $this->get(route('cms.posts.show', $plain))->assertOk();
        $this->get(route('cms.pages.show', $page))->assertOk();
        $headers = ['HX-Request' => 'true'];
        $this->get(route('cms.comments.index', $post->slug), $headers)->assertOk()->assertSee('子回复');
        $this
            ->get(route('cms.comments.replies', [$post->slug, $root->id]), $headers)
            ->assertOk()
            ->assertSee('子回复');
        $this->assertSame([], $queries, $theme);
    }

    public function test_sidebar_uses_public_site_totals_latest_post_and_tag_frequency(): void
    {
        $category = $this->makeTerm('category', '旧分类', 'old');
        $rare = $this->makeTerm('tag', '少用', 'rare');
        $popular = $this->makeTerm('tag', '常用', 'popular');
        $hidden = $this->makeTerm('tag', '未公开标签', 'hidden');
        $old = $this->makePost(['category_id' => $category->id, 'published_at' => now()->subYear()]);
        $old->tags()->sync([$rare->id, $popular->id]);
        $latest = $this->makePost(['title' => '全站最新文章']);
        $latest->tags()->attach($popular);
        $this->makePost(['type' => 'page'])->tags()->attach($hidden);
        $this->makePost(['status' => 'draft'])->tags()->attach($hidden);
        $this->makePost(['published_at' => now()->addDay()])->tags()->attach($hidden);

        $response = $this->get(route('cms.categories.show', $category))->assertOk()->assertSee('全站最新文章');
        $this->assertSame(1, $response->viewData('posts')->total());
        $this->assertSame(2, $response->viewData('siteStats')['posts']);
        $this->assertSame(['popular', 'rare'], $response->viewData('popularTags')->pluck('slug')->all());

        foreach (SiteSettings::THEMES as $theme) {
            SiteSettings::current()->update(['frontend_theme' => $theme]);
            $home = $this
                ->get(route('cms.home', ['page' => 2]))
                ->assertOk()
                ->assertDontSee('未公开标签');
            $this->assertSame(['popular', 'rare'], $home->viewData('popularTags')->pluck('slug')->all());
        }
    }

    public function test_profile_limits_card_tags_per_post_and_keeps_all_tags_on_details(): void
    {
        $tags = [];
        foreach (range(1, 7) as $i) {
            $tags[] = $this->makeTerm('tag', "标签{$i}", "tag-{$i}")->id;
        }
        $summary = str_repeat('手写摘要', 50);
        $this->makePost(['summary' => $summary, 'slug' => 'many-tags-1'])->tags()->sync($tags);
        $this->makePost(['summary' => $summary, 'slug' => 'many-tags-2'])->tags()->sync($tags);

        $home = $this->get(route('cms.home'))->assertOk()->assertSee($summary);
        $this->assertSame(array_slice($tags, 0, 6), $home->viewData('popularTags')->modelKeys());
        $preview = array_slice($tags, 0, 3);
        $this->assertSame(
            [$preview, $preview],
            $home
                ->viewData('posts')
                ->getCollection()
                ->map(static fn($card) => $card->tags->pluck('id')->all())
                ->all(),
        );
        $this->get(route('cms.posts.show', 'many-tags-1'))->assertOk()->assertSee('标签7');
    }

    public function test_reply_controls_follow_server_decisions(): void
    {
        $post = $this->makePost();
        $fields = ['post_id' => $post->id, 'nickname' => '读者', 'body' => '回复测试'];
        Comment::query()->create($fields + ['status' => CommentStatus::APPROVED]);
        Comment::query()->create($fields + ['status' => CommentStatus::DELETED]);
        $url = route('cms.comments.index', $post->slug);
        $thread = $this->get($url)->assertOk()->assertSee('comment-reply-form');
        $this->assertSame([true, false], array_column($thread->viewData('tree'), 'can_reply'));
        $post->update(['allow_comments' => false]);
        $closed = $this->get($url)->assertOk()->assertDontSee('comment-reply-form');
        $this->assertSame([false, false], array_column($closed->viewData('tree'), 'can_reply'));
    }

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
