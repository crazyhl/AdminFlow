<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\TaxonomyTerm;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TaxonomyTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_manages_terms_and_viewer_has_read_only_access(): void
    {
        $this->actingAs($this->user(Role::EDITOR), 'admin');
        $this->get(route('admin.cms.taxonomy.home'))->assertOk()->assertSee('新建分类');
        $fields = ['name' => '框架笔记', 'slug' => 'framework'];
        $this->post(route('admin.cms.taxonomy.store', 'category'), $fields)->assertRedirect();
        $this->post(route('admin.cms.taxonomy.store', 'tag'), $fields)->assertRedirect();

        $category = TaxonomyTerm::query()->where('kind', 'category')->sole();
        $this
            ->withHeader('HX-Request', 'true')
            ->post(route('admin.cms.taxonomy.store', 'category'), $fields)
            ->assertUnprocessable()
            ->assertSee('该标识已存在')
            ->assertSee('taxonomy-fields-new');
        $this
            ->patch(route('admin.cms.taxonomy.update', ['category', $category->id]), [
                'name' => '开发笔记',
                'slug' => 'framework',
            ])
            ->assertOk()
            ->assertHeader('HX-Reswap', 'none');

        $this
            ->get(route('admin.cms.taxonomy.index', ['kind' => 'category', 'search' => '开发']))
            ->assertOk()
            ->assertSee('开发笔记')
            ->assertDontSee('<html', false);
        $this->patch(route('admin.cms.taxonomy.update', ['tag', $category->id]), $fields)->assertNotFound();

        $this->actingAs($this->user(Role::VIEWER), 'admin');
        $this->get(route('admin.cms.taxonomy.index', 'category'))->assertOk()->assertDontSee('新建分类');
        $this->post(route('admin.cms.taxonomy.store', 'category'), $fields)->assertForbidden();
        $this->delete(route('admin.cms.taxonomy.destroy', ['category', $category->id]))->assertForbidden();
    }

    public function test_post_associations_respect_version_filters_and_deletion(): void
    {
        $this->actingAs($this->user(Role::EDITOR), 'admin');
        $category = $this->term('category', 'backend');
        $tag = $this->term('tag', 'laravel');
        $otherTag = $this->term('tag', 'hugo');
        $fields = [
            'title' => '关联验证文章',
            'slug' => 'associated-article',
            'body_markdown' => '一些内容',
            'status' => 'draft',
            'type' => 'post',
        ];

        $this->post(route('admin.cms.posts.store'), $fields + ['category_id' => $tag->id])->assertSessionHasErrors(
            'category_id',
        );
        $this->post(
            route('admin.cms.posts.store'),
            $fields + ['category_id' => $category->id, 'tag_ids' => [$tag->id]],
        )->assertRedirect();
        $post = Post::query()->where('slug', 'associated-article')->sole();
        $this->assertSame($category->id, $post->category_id);
        $this->assertSame([$tag->id], $post->tags()->get()->modelKeys());

        $this
            ->get(route('admin.cms.posts.index', ['category_id' => $category->id, 'tag_id' => $tag->id]))
            ->assertOk()
            ->assertSee($post->title);
        $this
            ->get(route('admin.cms.posts.index', ['category_id' => $category->id, 'tag_id' => $otherTag->id]))
            ->assertOk()
            ->assertDontSee($post->title);
        for ($index = 1; $index <= 15; $index++) {
            $copy = $post->replicate();
            $copy->slug = 'associated-article-' . $index;
            $copy->save();
            $copy->tags()->attach($tag);
        }
        $filters = ['category_id' => $category->id, 'tag_id' => $tag->id];
        $this
            ->get(route('admin.cms.posts.index', $filters))
            ->assertOk()
            ->assertSee(route('admin.cms.posts.index', $filters + ['page' => 2]));

        $this->put(
            route('admin.cms.posts.update', $post),
            $fields + ['lock_version' => 0, 'tag_ids' => [$otherTag->id]],
        )->assertConflict();
        $this->assertSame([$tag->id], $post->tags()->get()->modelKeys());
        $this->put(route('admin.cms.posts.update', $post), $fields + ['lock_version' => 1])->assertRedirect();
        $this->assertSame([$tag->id], $post->tags()->get()->modelKeys());
        $this->put(
            route('admin.cms.posts.update', $post),
            $fields + ['lock_version' => 2, 'clear_tags' => 1],
        )->assertRedirect();
        $this->assertSame([], $post->tags()->get()->modelKeys());

        $post->tags()->attach($tag);
        $this->delete(route('admin.cms.taxonomy.destroy', ['category', $category->id]))->assertRedirect();
        $this->delete(route('admin.cms.taxonomy.destroy', ['tag', $tag->id]))->assertRedirect();
        $this->assertNull($post->fresh()->category_id);
        $this->assertSame([], $post->tags()->get()->modelKeys());
    }

    public function test_htmx_validation_does_not_leak_old_input_and_preserves_empty_fields_and_pagination(): void
    {
        $editor = $this->user(Role::EDITOR);
        $this->actingAs($editor, 'admin');
        $term = $this->term('category', 'original-slug');
        $post = Post::query()->create([
            'user_id' => $editor->id,
            'title' => '文章标题',
            'slug' => 'post-real-slug',
            'type' => 'post',
            'status' => 'draft',
            'body_markdown' => '正文',
        ]);

        // 1. HTMX 422 清空 slug 不得回退旧值，且 _old_input 不得污染后续文章编辑页
        $this
            ->withHeader('HX-Request', 'true')
            ->patch(route('admin.cms.taxonomy.update', ['category', $term->id]), [
                'name' => '已修改名称',
                'slug' => '',
            ])
            ->assertUnprocessable()
            ->assertSee('请输入标识')
            ->assertDontSee('value="original-slug"', false);

        $this->withHeader('HX-Request', 'true')->post(route('admin.cms.taxonomy.store', 'category'), [
            'name' => '非法分类',
            'slug' => 'INVALID_SLUG',
        ])->assertUnprocessable();

        $this
            ->get(route('admin.cms.posts.edit', $post))
            ->assertOk()
            ->assertSee('value="post-real-slug"', false)
            ->assertDontSee('INVALID_SLUG');

        // 2. 分页列表第 2 页刷新保留 page=2，越界时自动回退第 1 页并设置 HX-Replace-Url
        for ($i = 1; $i <= 15; $i++) {
            $this->term('category', 'term-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT));
        }

        $this
            ->withHeader('HX-Request', 'true')
            ->get(route('admin.cms.taxonomy.index', ['kind' => 'category', 'page' => 2]))
            ->assertOk()
            ->assertSee('page=2', false);

        $lastTerm = TaxonomyTerm::query()->where('kind', 'category')->orderByDesc('name')->firstOrFail();
        $lastTerm->delete();

        $this
            ->withHeader('HX-Request', 'true')
            ->get(route('admin.cms.taxonomy.index', ['kind' => 'category', 'page' => 2]))
            ->assertOk()
            ->assertHeader('HX-Replace-Url', route('admin.cms.taxonomy.index', ['kind' => 'category']));
    }

    public function test_chinese_slugs_are_accepted_but_unsafe_slugs_are_rejected(): void
    {
        $this->actingAs($this->user(Role::EDITOR), 'admin');
        $this->post(route('admin.cms.taxonomy.store', 'category'), [
            'name' => '运维',
            'slug' => '运维',
        ])->assertRedirect();
        $this->assertDatabaseHas('cms_terms', ['kind' => 'category', 'slug' => '运维']);

        $this->post(route('admin.cms.taxonomy.store', 'tag'), [
            'name' => '客户端',
            'slug' => '客户端',
        ])->assertRedirect();
        $this->assertDatabaseHas('cms_terms', ['kind' => 'tag', 'slug' => '客户端']);

        foreach (['../etc', 'a/b', 'INVALID_SLUG', '有 空格'] as $bad) {
            $this->post(route('admin.cms.taxonomy.store', 'tag'), [
                'name' => '非法',
                'slug' => $bad,
            ])->assertSessionHasErrors('slug');
        }
    }

    private function user(Role $role): User
    {
        return User::query()->create([
            'name' => $role->value,
            'email' => $role->value . '@taxonomy.test',
            'password' => 'SampleTestingPassword2026',
            'role' => $role,
            'is_admin' => false,
            'is_active' => true,
        ]);
    }

    private function term(string $kind, string $slug): TaxonomyTerm
    {
        return TaxonomyTerm::query()->create(['kind' => $kind, 'name' => $slug, 'slug' => $slug]);
    }
}
