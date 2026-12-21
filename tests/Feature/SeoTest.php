<?php

namespace Tests\Feature;

use AdminFlow\CMS\Enums\CommentStatus;
use AdminFlow\CMS\Enums\PostStatus;
use AdminFlow\CMS\Enums\PostType;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

final class SeoTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([SiteSettings::THEME_PROFILE])]
    #[TestWith([SiteSettings::THEME_READING])]
    public function test_public_meta_fallbacks_and_overrides(string $theme): void
    {
        $settings = SiteSettings::current();
        $settings->update([
            'site_name' => 'AdminFlow',
            'site_description' => '站点简介',
            'seo_title' => null,
            'seo_description' => null,
            'frontend_theme' => $theme,
        ]);
        $category = $this->makeTerm(TaxonomyTerm::CATEGORY, '分类名', 'cat-name');
        $post = $this->makePost([
            'title' => '文章标题',
            'slug' => 'article-title',
            'summary' => '文章摘要',
            'cover_image_url' => 'https://example.test/cover.jpg',
            'cover_alt' => '封面说明',
            'category_id' => $category->id,
        ]);

        $this
            ->get(route('cms.home'))
            ->assertOk()
            ->assertSee('<title>AdminFlow</title>', false)
            ->assertSee('<meta name="description" content="站点简介">', false)
            ->assertSee('rel="canonical" href="' . route('cms.home') . '"', false)
            ->assertSee('property="og:type" content="website"', false)
            ->assertSee('name="twitter:card" content="summary"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertDontSee('name="robots"', false);

        $settings->update([
            'seo_title' => '默认 SEO 标题',
            'seo_description' => '默认 SEO 描述',
        ]);
        $this->get(route('cms.home'))->assertSee('<title>默认 SEO 标题</title>', false)->assertSee(
            '<meta name="description" content="默认 SEO 描述">',
            false,
        );

        $article = $this->get(route('cms.posts.show', $post))->assertOk();
        $article
            ->assertSee('<title>文章标题 · AdminFlow</title>', false)
            ->assertSee('<meta name="description" content="文章摘要">', false)
            ->assertSee('rel="canonical" href="' . route('cms.posts.show', $post) . '"', false)
            ->assertSee('property="og:type" content="article"', false)
            ->assertSee('property="og:image" content="https://example.test/cover.jpg"', false)
            ->assertSee('property="og:image:alt" content="封面说明"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertDontSee('name="robots"', false);
        $schemas = $this->jsonLdSchemas($article->getContent());
        $this->assertSame('BlogPosting', $schemas[0]['@type']);
        $this->assertSame('Organization', $schemas[0]['publisher']['@type']);
        $this->assertSame('AdminFlow', $schemas[0]['publisher']['name']);
        $this->assertSame('Person', $schemas[0]['author']['@type']);
        $this->assertSame('BreadcrumbList', $schemas[1]['@type']);
        $this->assertSame([1, 2, 3], array_column($schemas[1]['itemListElement'], 'position'));

        $post->update(['seo_title' => '自定义标题', 'seo_description' => '自定义描述']);
        $this->get(route('cms.posts.show', $post))->assertSee('<title>自定义标题</title>', false)->assertSee(
            '<meta name="description" content="自定义描述">',
            false,
        );

        $page = $this->makePost([
            'title' => '独立页面',
            'slug' => 'about-page',
            'type' => PostType::PAGE,
            'seo_description' => '页面 SEO',
        ]);
        $pageResponse = $this->get(route('cms.pages.show', $page))->assertOk();
        $pageResponse
            ->assertSee('<title>独立页面 · AdminFlow</title>', false)
            ->assertSee('<meta name="description" content="页面 SEO">', false)
            ->assertSee('property="og:type" content="website"', false);
        $this->assertSame('WebPage', $this->jsonLdSchemas($pageResponse->getContent())[0]['@type']);
    }

    public function test_taxonomy_and_archive_titles_descriptions_and_schemas(): void
    {
        SiteSettings::current()->update([
            'site_name' => 'AdminFlow',
            'seo_title' => null,
            'seo_description' => '全站 SEO',
            'site_description' => '站点简介',
        ]);
        $category = $this->makeTerm(TaxonomyTerm::CATEGORY, '分类名', 'category-name');
        $tag = $this->makeTerm(TaxonomyTerm::TAG, '标签名', 'tag-name');
        $post = $this->makePost(['category_id' => $category->id]);
        $post->tags()->attach($tag);

        $archive = $this->get(route('cms.archive'))->assertOk();
        $archive
            ->assertSee('<title>归档 · AdminFlow</title>', false)
            ->assertSee('<meta name="description" content="全站 SEO">', false)
            ->assertSee('rel="canonical" href="' . route('cms.archive') . '"', false);
        $this->assertSame('CollectionPage', $this->jsonLdSchemas($archive->getContent())[0]['@type']);

        $categoryResponse = $this->get(route('cms.categories.show', $category))->assertOk();
        $categoryResponse
            ->assertSee('<title>分类名 · AdminFlow</title>', false)
            ->assertSee('<meta name="description" content="全站 SEO">', false)
            ->assertSee('rel="canonical" href="' . route('cms.categories.show', $category) . '"', false);
        $categorySchemas = $this->jsonLdSchemas($categoryResponse->getContent());
        $this->assertSame('CollectionPage', $categorySchemas[0]['@type']);
        $this->assertSame('BreadcrumbList', $categorySchemas[1]['@type']);

        $this
            ->get(route('cms.tags.show', $tag))
            ->assertOk()
            ->assertSee('<title>标签名 · AdminFlow</title>', false)
            ->assertSee('rel="canonical" href="' . route('cms.tags.show', $tag) . '"', false);
    }

    public function test_canonical_pagination_strips_other_query_parameters_and_page_one(): void
    {
        $this->get(route('cms.home', ['utm_source' => 'x', 'page' => 2]))->assertSee(
            'rel="canonical" href="' . route('cms.home', ['page' => 2]) . '"',
            false,
        )->assertDontSee('utm_source', false);
        $this->get(route('cms.home', ['page' => 1]))->assertSee(
            'rel="canonical" href="' . route('cms.home') . '"',
            false,
        )->assertDontSee('?page=1', false);
        $this->get(route('cms.archive', ['utm_source' => 'x', 'page' => 2]))->assertSee(
            'rel="canonical" href="' . route('cms.archive', ['page' => 2]) . '"',
            false,
        )->assertDontSee('utm_source', false);
        $term = $this->makeTerm(TaxonomyTerm::CATEGORY, '分页分类', 'page-cat');
        $this->get(route('cms.categories.show', [$term, 'utm_source' => 'x', 'page' => 2]))->assertSee(
            'rel="canonical" href="' . route('cms.categories.show', [$term, 'page' => 2]) . '"',
            false,
        )->assertDontSee('utm_source', false);
    }

    public function test_json_ld_is_valid_escaped_and_omits_missing_author_and_image(): void
    {
        $post = $this->makePost([
            'title' => '</script>安全标题',
            'slug' => 'script-safe-title',
            'summary' => null,
            'body_html' => '<p>正文 &amp; 内容</p>',
            'cover_image_url' => null,
        ]);

        $response = $this->get(route('cms.posts.show', $post))->assertOk();
        $html = $response->getContent();
        $this->assertStringNotContainsString('</script>安全标题', $html);
        $response
            ->assertSee('name="twitter:card" content="summary"', false)
            ->assertDontSee('property="og:image"', false)
            ->assertDontSee('name="twitter:image"', false);
        $schemas = $this->jsonLdSchemas($html);
        $this->assertSame('</script>安全标题', $schemas[0]['headline']);
        $this->assertSame('正文 & 内容', $schemas[0]['description']);
        $this->assertArrayHasKey('author', $schemas[0]);
        $this->assertArrayNotHasKey('image', $schemas[0]);

        $post->update(['user_id' => null]);
        $schemas = $this->jsonLdSchemas($this->get(route('cms.posts.show', $post->slug))->assertOk()->getContent());
        $this->assertArrayNotHasKey('author', $schemas[0]);
    }

    public function test_seo_fields_persist_trim_clear_and_validate_limits(): void
    {
        $admin = $this->makeAdmin();
        $base = [
            'title' => 'SEO 测试',
            'slug' => 'seo-test',
            'summary' => '摘要',
            'seo_title' => '  SEO 标题  ',
            'seo_description' => ' SEO 描述 ',
            'body_markdown' => '正文',
            'type' => 'post',
            'status' => 'draft',
            'lock_version' => 1,
        ];
        $this->actingAs($admin, 'admin')->post(route('admin.cms.posts.store'), $base)->assertRedirect();
        $post = Post::query()->where('slug', 'seo-test')->firstOrFail();
        $this->assertSame('SEO 标题', $post->seo_title);
        $this->assertSame('SEO 描述', $post->seo_description);
        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.posts.edit', $post))
            ->assertOk()
            ->assertSee('name="seo_title"', false)
            ->assertSee('name="seo_description"', false)
            ->assertSee('SEO 标题');

        $this
            ->actingAs($admin, 'admin')
            ->put(
                route('admin.cms.posts.update', $post),
                array_merge($base, ['seo_title' => ' ', 'seo_description' => '', 'lock_version' => 1]),
            )
            ->assertRedirect();
        $post->refresh();
        $this->assertNull($post->seo_title);
        $this->assertNull($post->seo_description);

        $this
            ->actingAs($admin, 'admin')
            ->post(
                route('admin.cms.posts.store'),
                array_merge($base, [
                    'slug' => 'seo-boundary',
                    'seo_title' => str_repeat('题', 120),
                    'seo_description' => str_repeat('述', 250),
                ]),
            )
            ->assertRedirect();
        $this->assertSame(120, mb_strlen(Post::query()->where('slug', 'seo-boundary')->value('seo_title')));

        $invalid = array_merge($base, [
            'slug' => 'seo-too-long',
            'seo_title' => str_repeat('x', 121),
            'seo_description' => str_repeat('x', 251),
        ]);
        $this
            ->actingAs($admin, 'admin')
            ->post(route('admin.cms.posts.store'), $invalid)
            ->assertSessionHasErrors(['seo_title', 'seo_description']);

        $htmx = $this->actingAs($admin, 'admin')->post(route('admin.cms.posts.store'), $invalid, [
            'HX-Request' => 'true',
        ])->assertUnprocessable();
        $trigger = json_decode((string) $htmx->headers->get('HX-Trigger'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('SEO 标题不能超过 120 个字符', $trigger['showToast']['message']);
    }

    public function test_robots_txt_sitemap_lastmod_and_unpublished_isolation(): void
    {
        $this
            ->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee("User-agent: *\nAllow: /\nDisallow: /admin\n\nSitemap: " . route('cms.sitemap'), false);

        $empty = $this->sitemapEntries($this->get(route('cms.sitemap'))->assertOk()->getContent());
        $this->assertArrayNotHasKey('lastmod', $empty[route('cms.home')] ?? []);
        $this->assertArrayNotHasKey('lastmod', $empty[route('cms.archive')] ?? []);

        $category = $this->makeTerm(TaxonomyTerm::CATEGORY, 'Sitemap 分类', 'sitemap-cat');
        $tag = $this->makeTerm(TaxonomyTerm::TAG, 'Sitemap 标签', 'sitemap-tag');
        $postTime = now()->subDays(3)->startOfSecond();
        $post = $this->makePost([
            'title' => '公开文章',
            'slug' => 'public-post',
            'category_id' => $category->id,
            'updated_at' => $postTime,
        ]);
        $post->tags()->attach($tag);
        $page = $this->makePost([
            'title' => '公开页面',
            'slug' => 'public-page',
            'type' => PostType::PAGE,
            'updated_at' => now()->subDay()->startOfSecond(),
        ]);
        $draft = $this->makePost([
            'title' => '草稿不可见',
            'slug' => 'draft-hidden',
            'status' => PostStatus::DRAFT,
            'published_at' => null,
            'updated_at' => now()->addDay(),
        ]);
        $entries = $this->sitemapEntries($this->get(route('cms.sitemap'))->assertOk()->getContent());

        $this->assertSame($page->updated_at->toAtomString(), $entries[route('cms.home')]['lastmod']);
        $this->assertSame($post->updated_at->toAtomString(), $entries[route('cms.archive')]['lastmod']);
        $this->assertSame($post->updated_at->toAtomString(), $entries[route('cms.posts.show', $post)]['lastmod']);
        $this->assertSame($page->updated_at->toAtomString(), $entries[route('cms.pages.show', $page)]['lastmod']);
        $this->assertSame(
            $post->updated_at->toAtomString(),
            $entries[route('cms.categories.show', $category)]['lastmod'],
        );
        $this->assertSame($post->updated_at->toAtomString(), $entries[route('cms.tags.show', $tag)]['lastmod']);
        $this->assertArrayNotHasKey(route('cms.posts.show', $draft), $entries);
        $this->assertStringNotContainsString($draft->slug, $this->get(route('cms.home'))->getContent());

        $this->get(route('cms.posts.show', $draft))->assertNotFound();
        $this->get(route('cms.feed'))->assertOk()->assertDontSee($draft->title);
    }

    public function test_noindex_headers_cover_admin_preview_and_comment_routes(): void
    {
        $this
            ->get(route('admin.login'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $admin = $this->makeAdmin();
        $post = $this->makePost(['slug' => 'header-post']);
        $comment = Comment::query()->create([
            'post_id' => $post->id,
            'nickname' => '访客',
            'body' => '已审评论',
            'status' => CommentStatus::APPROVED,
        ]);

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.posts.preview', $post))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->actingAs($admin, 'admin')->post(route('admin.cms.posts.preview-render'), [
            'body_markdown' => '内容',
        ])->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $public = $this->get(route('cms.posts.show', $post))->assertOk();
        $this->assertFalse($public->headers->has('X-Robots-Tag'));
        $this->get(route('cms.comments.index', $post))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(route('cms.comments.replies', [$post->slug, $comment->id]))->assertOk()->assertHeader(
            'X-Robots-Tag',
            'noindex, nofollow',
        );
        $this->post(route('cms.comments.store', $post), [
            'nickname' => '访客',
            'body' => '新评论',
            '_token' => csrf_token(),
        ])->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    private function makeAdmin(): User
    {
        return User::query()->create([
            'name' => '管理员',
            'email' => 'seo-admin-' . uniqid() . '@test.local',
            'password' => 'password',
            'role' => Role::SUPER_ADMIN,
            'is_admin' => true,
            'is_active' => true,
        ]);
    }

    private function makeTerm(string $kind, string $name, string $slug): TaxonomyTerm
    {
        return TaxonomyTerm::query()->create(['kind' => $kind, 'name' => $name, 'slug' => $slug]);
    }

    private function makePost(array $attributes = []): Post
    {
        $updatedAt = $attributes['updated_at'] ?? null;
        unset($attributes['updated_at']);
        $user = User::query()->first() ?? User::query()->create([
            'name' => '作者',
            'email' => uniqid() . '@test.local',
            'password' => 'password',
            'role' => Role::EDITOR,
            'is_active' => true,
        ]);
        $post = Post::query()->create(array_merge([
            'user_id' => $user->id,
            'title' => '测试文章',
            'slug' => uniqid('post-'),
            'body_markdown' => '正文',
            'body_html' => '<p>正文</p>',
            'type' => PostType::POST,
            'status' => PostStatus::PUBLISHED,
            'published_at' => now(),
            'lock_version' => 1,
        ], $attributes));
        if ($updatedAt instanceof Carbon) {
            Post::query()->whereKey($post->id)->update(['updated_at' => $updatedAt]);
            $post->refresh();
        }

        return $post;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function jsonLdSchemas(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        $schemas = [];
        foreach ($matches[1] as $json) {
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            $this->assertIsArray($decoded);
            $schemas[] = $decoded;
        }
        $this->assertNotEmpty($schemas);

        return $schemas;
    }

    /**
     * @return array<string, array{lastmod?: string}>
     */
    private function sitemapEntries(string $xml): array
    {
        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('sm', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $entries = [];
        foreach ($xpath->query('//sm:url') as $url) {
            $loc = $xpath->query('sm:loc', $url)?->item(0)?->textContent;
            if ($loc === null) {
                continue;
            }
            $lastmod = $xpath->query('sm:lastmod', $url)?->item(0)?->textContent;
            $entries[$loc] = $lastmod === null ? [] : ['lastmod' => $lastmod];
        }

        return $entries;
    }
}
