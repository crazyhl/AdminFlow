<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\ImportBatch;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\CMS\Services\HugoImportService;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class HugoImportApplyTest extends TestCase
{
    use RefreshDatabase;

    public function test_apply_creates_posts_with_taxonomy_and_is_idempotent(): void
    {
        $root = $this->hugoRoot();
        $this->writeFixtures($root);
        $author = $this->author();

        try {
            $batch = app(HugoImportService::class)->run($root, ImportBatch::MODE_APPLY, $author);

            $this->assertSame(3, $batch->stats['created']);
            $this->assertDatabaseCount('cms_posts', 3);
            $this->assertDatabaseHas('cms_posts', [
                'source_id' => 'posts/php.md',
                'slug' => 'php-article',
                'status' => 'published',
            ]);
            $this->assertDatabaseHas('cms_posts', [
                'source_id' => 'pages/about.md',
                'type' => 'page',
            ]);
            $this->assertSame('draft', Post::query()->where('source_id', 'posts/draft.md')->sole()->status->value);
            $this->assertDatabaseHas('cms_terms', [
                'kind' => 'category',
                'name' => 'PHP',
                'slug' => 'php',
            ]);
            $this->assertDatabaseHas('cms_terms', [
                'kind' => 'tag',
                'name' => '客户端',
                'slug' => '客户端',
            ]);

            $tagNames = Post::query()
                ->where('source_id', 'posts/php.md')
                ->sole()
                ->tags()
                ->pluck('name')
                ->all();
            sort($tagNames);
            $this->assertSame(['依赖注入', '客户端', '算法'], $tagNames);

            $terms = TaxonomyTerm::query()->count();
            $second = app(HugoImportService::class)->run($root, ImportBatch::MODE_APPLY, $author);

            $this->assertSame(3, $second->stats['skipped']);
            $this->assertDatabaseCount('cms_posts', 3);
            $this->assertSame($terms, TaxonomyTerm::query()->count());
        } finally {
            File::deleteDirectory($root);
        }
    }

    public function test_apply_updates_source_changes_until_cms_is_modified(): void
    {
        $root = $this->hugoRoot();
        $this->writeFixtures($root);
        $author = $this->author();

        try {
            app(HugoImportService::class)->run($root, ImportBatch::MODE_APPLY, $author);
            $post = Post::query()->where('source_id', 'posts/php.md')->sole();
            File::put($root . '/content/posts/php.md', str_replace(
                '正文。',
                '正文更新。',
                File::get($root . '/content/posts/php.md'),
            ));

            $batch = app(HugoImportService::class)->run($root, ImportBatch::MODE_APPLY, $author);
            $this->assertSame(1, $batch->stats['updated']);
            $this->assertStringContainsString('正文更新。', $post->fresh()->body_markdown);

            $post->fresh()->update(['title' => 'CMS 人工标题']);
            File::put($root . '/content/posts/php.md', str_replace(
                '正文更新。',
                '源再次变化。',
                File::get($root . '/content/posts/php.md'),
            ));

            $batch = app(HugoImportService::class)->run($root, ImportBatch::MODE_APPLY, $author);
            $this->assertSame(1, $batch->stats['conflict']);
            $this->assertSame('CMS 人工标题', $post->fresh()->title);
        } finally {
            File::deleteDirectory($root);
        }
    }

    public function test_slug_owned_by_another_post_is_conflict(): void
    {
        $root = $this->hugoRoot();
        $this->writeFixtures($root);
        $author = $this->author();

        try {
            Post::query()->create([
                'user_id' => $author->id,
                'title' => '占位文章',
                'slug' => 'php-article',
                'type' => 'post',
                'status' => 'draft',
                'body_markdown' => '占位正文',
            ]);

            $batch = app(HugoImportService::class)->run($root, ImportBatch::MODE_APPLY, $author);

            $this->assertSame(1, $batch->stats['conflict']);
            $this->assertSame(2, $batch->stats['created']);
            $this->assertDatabaseMissing('cms_posts', ['source_id' => 'posts/php.md']);
            $this->assertSame('占位文章', Post::query()->where('slug', 'php-article')->sole()->title);
        } finally {
            File::deleteDirectory($root);
        }
    }

    private function hugoRoot(): string
    {
        return storage_path('framework/testing/hugo-apply-' . uniqid());
    }

    private function writeFixtures(string $root): void
    {
        File::ensureDirectoryExists($root . '/content/posts');
        File::ensureDirectoryExists($root . '/content/pages');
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
        File::put(
            $root . '/content/pages/about.md',
            "---\ntitle: 关于\ndate: 2024-03-04T00:00:00+08:00\n---\n页面正文",
        );
    }

    private function author(): User
    {
        return User::query()->create([
            'name' => 'Importer',
            'email' => 'import@example.com',
            'password' => 'SecretPass2026',
            'role' => Role::SUPER_ADMIN,
            'is_admin' => true,
            'is_active' => true,
        ]);
    }
}
