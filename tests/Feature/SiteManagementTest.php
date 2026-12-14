<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\NavigationItem;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SiteManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_persist_and_site_management_requires_super_admin(): void
    {
        $this->actingAs($this->user(Role::EDITOR), 'admin');
        $this->get(route('admin.cms.settings.edit'))->assertForbidden();
        $this->patch(route('admin.cms.settings.update'), ['site_name' => '不可写入'])->assertForbidden();
        $this->get(route('admin.cms.navigation.index'))->assertForbidden();
        $this->get(route('admin.cms.navigation.create'))->assertForbidden();
        $this->post(route('admin.cms.navigation.store'), [])->assertForbidden();

        $this->actingAs($this->user(Role::SUPER_ADMIN), 'admin');
        $this->assertFalse(SiteSettings::current()->comments_auto_approve);
        $this->assertSame(SiteSettings::THEME_PROFILE, SiteSettings::current()->frontend_theme);
        $this
            ->get(route('admin.cms.settings.edit'))
            ->assertOk()
            ->assertSee('站点名称')
            ->assertSee('评论自动通过')
            ->assertSee('前台主题');
        $this->patch(route('admin.cms.settings.update'), [
            'site_name' => '开发手记',
            'site_description' => '记录开发',
            'seo_title' => '开发手记 SEO',
            'seo_description' => '开发和迁移',
            'comments_auto_approve' => '1',
            'frontend_theme' => SiteSettings::THEME_READING,
            'id' => 2,
        ])->assertRedirect(route('admin.cms.settings.edit'));
        $this->get(route('admin.cms.settings.edit'))->assertOk()->assertSee('开发手记 SEO');
        $this->assertDatabaseCount('cms_site_settings', 1);
        $this->assertTrue(SiteSettings::current()->fresh()->comments_auto_approve);
        $this->assertSame(SiteSettings::THEME_READING, SiteSettings::current()->fresh()->frontend_theme);
        $this->patch(route('admin.cms.settings.update'), [
            'site_name' => '开发手记',
            'frontend_theme' => 'invalid-theme',
        ])->assertSessionHasErrors('frontend_theme');
        $this->assertSame(SiteSettings::THEME_READING, SiteSettings::current()->fresh()->frontend_theme);

        $this
            ->withHeader('HX-Request', 'true')
            ->patch(route('admin.cms.settings.update'), ['site_name' => []])
            ->assertUnprocessable()
            ->assertSee('id="site-settings"', false);
        $this->assertSame('开发手记', SiteSettings::current()->site_name);
        $this->patch(route('admin.cms.settings.update'), [
            'site_name' => '开发手记',
            'seo_title' => '',
        ])->assertOk()->assertHeader('HX-Trigger');
        $this->assertNull(SiteSettings::current()->seo_title);
    }

    public function test_navigation_validates_targets_and_persists_order_and_status(): void
    {
        $admin = $this->user(Role::SUPER_ADMIN);
        $this->actingAs($admin, 'admin');
        $post = Post::query()->create([
            'user_id' => $admin->id,
            'title' => '关于本站',
            'slug' => 'about',
            'type' => 'page',
            'status' => 'draft',
            'body_markdown' => '内容',
        ]);

        $this->get(route('admin.cms.navigation.index'))->assertOk()->assertSee('暂无导航项');
        $this->post(route('admin.cms.navigation.store'), [
            'label' => '关于',
            'kind' => 'content',
            'post_id' => $post->id,
        ])->assertRedirect();
        $this->post(route('admin.cms.navigation.store'), [
            'label' => '外部',
            'kind' => 'external',
            'external_url' => 'ftp://example.org/docs',
        ])->assertRedirect(route('admin.cms.navigation.create'))->assertSessionHasErrors('external_url');
        $this
            ->get(route('admin.cms.navigation.create'))
            ->assertOk()
            ->assertSee('value="外部"', false)
            ->assertSee('value="ftp://example.org/docs"', false)
            ->assertSee('请输入有效的 HTTP 或 HTTPS 地址。')
            ->assertDontSee('hx-post=', false);
        $this->post(route('admin.cms.navigation.store'), [
            'label' => '文档',
            'kind' => 'external',
            'external_url' => 'https://example.org/docs',
            'post_id' => $post->id,
        ])->assertRedirect();

        $page = NavigationItem::query()->where('label', '关于')->sole();
        $docs = NavigationItem::query()->where('label', '文档')->sole();
        $this->assertNull($docs->post_id);
        $this->patch(route('admin.cms.navigation.move', $docs), ['direction' => 'up'])->assertRedirect();
        $this
            ->get(route('admin.cms.navigation.index'))
            ->assertOk()
            ->assertSeeInOrder(['文档', '关于'])
            ->assertSee('hx-sync="#navigation-form-container:replace"', false)
            ->assertDontSee('data-navigation-form', false);
        $this
            ->withHeader('HX-Request', 'true')
            ->get(route('admin.cms.navigation.create'))
            ->assertOk()
            ->assertSee('navigation-fields-new')
            ->assertSee('data-modal-title="新建导航项"', false)
            ->assertSee('hx-post=', false)
            ->assertDontSee('<html', false);
        $this
            ->withHeader('HX-Request', 'true')
            ->get(route('admin.cms.navigation.edit', $page))
            ->assertOk()
            ->assertSee('navigation-fields-' . $page->id)
            ->assertSee('data-modal-title="编辑导航项"', false)
            ->assertDontSee('<html', false);
        $this->withoutHeader('HX-Request')->patch(route('admin.cms.navigation.update', $page), [
            'label' => '修改失败的导航',
            'kind' => 'external',
            'external_url' => 'ftp://invalid.test',
        ])->assertRedirect(route('admin.cms.navigation.edit', $page))->assertSessionHasErrors('external_url');
        $this
            ->get(route('admin.cms.navigation.edit', $page))
            ->assertOk()
            ->assertSee('value="修改失败的导航"', false)
            ->assertSee('value="ftp://invalid.test"', false)
            ->assertSee('请输入有效的 HTTP 或 HTTPS 地址。');
        $this->assertTrue($docs->fresh()->position < $page->fresh()->position);

        // 已启用导航项所关联的文章被删除时，必须同步停用该导航项
        $this->assertTrue($page->fresh()->is_enabled);
        $post->delete();
        $this->assertNull($page->fresh()->post_id);
        $this->assertFalse($page->fresh()->is_enabled);
        $this->patch(route('admin.cms.navigation.status', $page), ['is_enabled' => true])->assertRedirect();
        $this->assertFalse($page->fresh()->is_enabled);
        $this
            ->withHeader('HX-Request', 'true')
            ->get(route('admin.cms.navigation.index'))
            ->assertOk()
            ->assertSee('内容已删除')
            ->assertDontSee('<html', false);
        $this->patch(route('admin.cms.navigation.update', $page), [
            'label' => '关于',
            'kind' => 'external',
            'external_url' => 'https://example.org/about',
        ])->assertOk()->assertHeader('HX-Trigger');
        $this->assertSame('https://example.org/about', $page->fresh()->external_url);
        $this->delete(route('admin.cms.navigation.destroy', $docs))->assertOk();
        $this->assertModelMissing($docs);
    }

    private function user(Role $role): User
    {
        return User::query()->create([
            'name' => $role->value,
            'email' => $role->value . '@site-management.test',
            'password' => str_repeat('Fixture', 4),
            'role' => $role,
            'is_admin' => $role === Role::SUPER_ADMIN,
            'is_active' => true,
        ]);
    }
}
