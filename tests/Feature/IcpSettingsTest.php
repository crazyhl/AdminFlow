<?php

namespace Tests\Feature;

use AdminFlow\CMS\Models\SiteSettings;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\CoreSetting;
use AdminFlow\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class IcpSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_settings_require_super_admin_and_display_in_admin_and_login(): void
    {
        $admin = $this->user(Role::SUPER_ADMIN);
        $editor = $this->user(Role::EDITOR);

        $this->actingAs($editor, 'admin')->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($editor, 'admin')->patch(route('admin.settings.update'), [
            'icp_number' => '京ICP备00000000号-1',
        ])->assertForbidden();

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('系统设置')
            ->assertSee('name="icp_number"', false);

        $this->actingAs($admin, 'admin')->patch(route('admin.settings.update'), [
            'icp_number' => '  粤ICP备12345678号-1  ',
        ])->assertRedirect(route('admin.settings.edit'));
        $this->assertSame('粤ICP备12345678号-1', CoreSetting::current()->icp_number);
        $this->assertDatabaseHas('adminflow_audit_logs', ['action' => 'core.settings.update']);

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('系统设置')
            ->assertSee('粤ICP备12345678号-1')
            ->assertSee('href="https://beian.miit.gov.cn/"', false)
            ->assertSee('rel="noopener noreferrer"', false);

        auth('admin')->logout();
        $this
            ->get(route('admin.login'))
            ->assertOk()
            ->assertSee('粤ICP备12345678号-1')
            ->assertSee('href="https://beian.miit.gov.cn/"', false);

        $this
            ->actingAs($admin, 'admin')
            ->patch(route('admin.settings.update'), ['icp_number' => str_repeat('x', 65)])
            ->assertSessionHasErrors('icp_number');
        $this->assertSame('粤ICP备12345678号-1', CoreSetting::current()->icp_number);

        $this
            ->actingAs($admin, 'admin')
            ->withHeader('HX-Request', 'true')
            ->patch(route('admin.settings.update'), ['icp_number' => str_repeat('x', 65)])
            ->assertUnprocessable()
            ->assertSee('id="core-settings"', false);

        $this->withoutHeader('HX-Request');
        $this->actingAs($admin, 'admin')->patch(route('admin.settings.update'), [
            'icp_number' => '',
        ])->assertRedirect(route('admin.settings.edit'));
        $this->assertNull(CoreSetting::current()->icp_number);
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertOk()->assertDontSee('beian.miit.gov.cn');

        auth('admin')->logout();
        $this->get(route('admin.login'))->assertOk()->assertDontSee('beian.miit.gov.cn');
    }

    public function test_cms_icp_override_and_global_fallback_on_both_frontend_themes(): void
    {
        CoreSetting::current()->update(['icp_number' => '京ICP备11111111号-1']);
        $admin = $this->user(Role::SUPER_ADMIN);
        $settings = SiteSettings::current();
        $settings->update([
            'site_name' => '测试站点',
            'site_description' => '站点简介',
            'frontend_theme' => SiteSettings::THEME_PROFILE,
        ]);

        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.cms.settings.edit'))
            ->assertOk()
            ->assertSee('ICP 备案号（可选，留空沿用全局）');

        $this->actingAs($admin, 'admin')->patch(route('admin.cms.settings.update'), [
            'site_name' => '测试站点',
            'site_description' => '站点简介',
            'frontend_theme' => SiteSettings::THEME_PROFILE,
            'icp_number' => ' 沪ICP备22222222号-1 ',
        ])->assertRedirect(route('admin.cms.settings.edit'));
        $this->assertSame('沪ICP备22222222号-1', SiteSettings::current()->icp_number);

        foreach (SiteSettings::THEMES as $theme) {
            SiteSettings::current()->update(['frontend_theme' => $theme]);
            $this
                ->get(route('cms.home'))
                ->assertOk()
                ->assertSee('沪ICP备22222222号-1')
                ->assertDontSee('京ICP备11111111号-1')
                ->assertSee('href="https://beian.miit.gov.cn/"', false)
                ->assertSee('rel="noopener noreferrer"', false)
                ->assertSee($theme === SiteSettings::THEME_PROFILE ? 'theme-profile' : 'theme-reading', false);
        }

        // 后台始终显示 Core 全局值，不受 CMS 前台覆盖影响。
        $this
            ->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('京ICP备11111111号-1')
            ->assertDontSee('沪ICP备22222222号-1');

        SiteSettings::current()->update(['icp_number' => null]);
        foreach (SiteSettings::THEMES as $theme) {
            SiteSettings::current()->update(['frontend_theme' => $theme]);
            $this
                ->get(route('cms.home'))
                ->assertOk()
                ->assertSee('京ICP备11111111号-1')
                ->assertDontSee('沪ICP备22222222号-1');
        }

        CoreSetting::current()->update(['icp_number' => null]);
        $this->get(route('cms.home'))->assertOk()->assertDontSee('beian.miit.gov.cn');

        $this
            ->actingAs($admin, 'admin')
            ->patch(route('admin.cms.settings.update'), [
                'site_name' => '测试站点',
                'icp_number' => str_repeat('x', 65),
            ])
            ->assertSessionHasErrors('icp_number');
        $this->assertNull(SiteSettings::current()->icp_number);
    }

    private function user(Role $role): User
    {
        return User::query()->create([
            'name' => $role->value . '-icp',
            'email' => $role->value . '-' . uniqid() . '@icp.test',
            'password' => 'password',
            'role' => $role,
            'is_admin' => $role === Role::SUPER_ADMIN,
            'is_active' => true,
        ]);
    }
}
