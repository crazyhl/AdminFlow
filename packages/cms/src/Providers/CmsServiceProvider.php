<?php

namespace AdminFlow\CMS\Providers;

use AdminFlow\CMS\Commands\BackfillMediaHashes;
use AdminFlow\CMS\Commands\ImportHugo;
use AdminFlow\CMS\Models\Comment;
use AdminFlow\CMS\Models\Post;
use AdminFlow\CMS\Policies\CommentPolicy;
use AdminFlow\CMS\Policies\PostPolicy;
use AdminFlow\CMS\Services\CommentService;
use AdminFlow\CMS\Services\FrontendService;
use AdminFlow\CMS\Services\HugoImportService;
use AdminFlow\CMS\Services\MarkdownService;
use AdminFlow\CMS\Services\PostAuthorSafety;
use AdminFlow\CMS\Services\PostDataResolver;
use AdminFlow\CMS\Services\PostService;
use AdminFlow\CMS\Services\PostSlugService;
use AdminFlow\Core\Enums\Role;
use AdminFlow\Core\Models\User;
use AdminFlow\Core\Services\NavigationRegistry;
use AdminFlow\Core\Services\PermissionRegistry;
use AdminFlow\Core\Services\UserService;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class CmsServiceProvider extends ServiceProvider
{
    /**
     * 注册 CMS 服务
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/adminflow-cms.php', 'adminflow-cms');
        $this->app->singleton(MarkdownService::class, static fn() => new MarkdownService());
        $this->app->singleton(CommentService::class, static fn() => new CommentService());
        $this->app->singleton(
            FrontendService::class,
            static fn($app) => new FrontendService($app->make(CommentService::class)),
        );
        $this->app->singleton(PostDataResolver::class, static fn() => new PostDataResolver());
        $this->app->singleton(HugoImportService::class);
        $this->app->singleton(PostSlugService::class, static fn() => new PostSlugService());
        $this->app->singleton(
            PostService::class,
            static fn($app) => new PostService(
                $app->make(MarkdownService::class),
                $app->make(PostDataResolver::class),
                $app->make(PostSlugService::class),
            ),
        );
    }

    /**
     * 引导 CMS 路由、视图、迁移与权限
     */
    public function boot(Router $router): void
    {
        // 注册授权策略
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);
        Gate::define(
            'cms.media.view',
            static fn(User $user): bool => $user->isSuperAdmin() || $user->hasPermission('cms.posts.edit'),
        );
        Gate::define('cms.media.upload', static fn(User $user): bool => $user->isSuperAdmin());
        Gate::define('cms.site.manage', static fn(User $user): bool => $user->isSuperAdmin());
        Gate::define('cms.import.view', static fn(User $user): bool => $user->isSuperAdmin());
        Gate::define(
            'cms.taxonomy.manage',
            static fn(User $user): bool => $user->isSuperAdmin() || $user->hasPermission('cms.taxonomy.manage'),
        );

        // 注册插件权限
        if ($this->app->bound(PermissionRegistry::class)) {
            /** @var PermissionRegistry $registry */
            $registry = $this->app->make(PermissionRegistry::class);

            $registry->registerRolePermissions(Role::EDITOR, [
                'cms.posts.view',
                'cms.posts.create',
                'cms.posts.edit',
                'cms.posts.publish',
                'cms.posts.delete',
                'cms.taxonomy.manage',
                'cms.comments.moderate',
            ]);

            $registry->registerRolePermissions(Role::VIEWER, [
                'cms.posts.view',
            ]);
        }

        // 注册业务插件删除前扩展点：防止未执行升级迁移的历史库在删除用户时发生外键级联误删
        if ($this->app->bound(UserService::class)) {
            $this->app->make(UserService::class)->beforeDelete([PostAuthorSafety::class, 'safeDissociate']);
        }

        // 注册 CMS 侧边栏菜单与所需权限
        if ($this->app->bound(NavigationRegistry::class)) {
            /** @var NavigationRegistry $navRegistry */
            $navRegistry = $this->app->make(NavigationRegistry::class);
            $navRegistry->registerSection('cms', '创作工坊 (CMS 插件)', 30, version: config('adminflow-cms.version'));
            $navRegistry->registerItem('cms', [
                'title' => 'Markdown 文章写作',
                'route' => 'admin.cms.posts.index',
                'active' => 'admin.cms.posts.*',
                'icon' => 'bi-pen',
                'permission' => 'cms.posts.view',
                'order' => 10,
            ]);
            $navRegistry->registerItem('cms', [
                'title' => '评论审核',
                'route' => 'admin.cms.comments.index',
                'active' => 'admin.cms.comments.*',
                'icon' => 'bi-chat-dots',
                'permission' => 'cms.comments.moderate',
                'order' => 20,
            ]);
            $navRegistry->registerItem('cms', [
                'title' => '分类与标签',
                'route' => 'admin.cms.taxonomy.home',
                'active' => 'admin.cms.taxonomy.*',
                'icon' => 'bi-tags',
                'permission' => 'cms.posts.view',
                'order' => 30,
            ]);
            $navRegistry->registerItem('cms', [
                'title' => '媒体库',
                'route' => 'admin.cms.media.index',
                'active' => 'admin.cms.media.*',
                'icon' => 'bi-images',
                'permission' => static fn(User $user): bool => Gate::forUser($user)->allows('cms.media.view'),
                'order' => 40,
            ]);
            $navRegistry->registerItem('cms', [
                'title' => 'Hugo 导入',
                'route' => 'admin.cms.imports.index',
                'active' => 'admin.cms.imports.*',
                'icon' => 'bi-cloud-arrow-down',
                'permission' => static fn(User $user): bool => Gate::forUser($user)->allows('cms.import.view'),
                'order' => 70,
            ]);
            $navRegistry->registerItem('cms', [
                'title' => '站点设置',
                'route' => 'admin.cms.settings.edit',
                'active' => 'admin.cms.settings.*',
                'icon' => 'bi-gear',
                'permission' => static fn(User $user): bool => Gate::forUser($user)->allows('cms.site.manage'),
                'order' => 60,
            ]);
            $navRegistry->registerItem('cms', [
                'title' => '导航管理',
                'route' => 'admin.cms.navigation.index',
                'active' => 'admin.cms.navigation.*',
                'icon' => 'bi-list-ul',
                'permission' => static fn(User $user): bool => Gate::forUser($user)->allows('cms.site.manage'),
                'order' => 50,
            ]);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                BackfillMediaHashes::class,
                ImportHugo::class,
            ]);
        }

        View::composer('adminflow-core::dashboard', static function (\Illuminate\View\View $view): void {
            $view->with([
                'cmsPostStats' => app(PostService::class)->getStatistics(),
                'cmsCommentStats' => app(CommentService::class)->statistics(),
            ]);
        });

        // 自动加载 CMS 数据表迁移
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // 自动加载 CMS 视图
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'adminflow-cms');

        $this->loadRoutesFrom(__DIR__ . '/../../routes/media.php');

        // 加载 CMS 前台公开路由
        if (file_exists(__DIR__ . '/../../routes/public.php')) {
            $this->loadRoutesFrom(__DIR__ . '/../../routes/public.php');
        }

        // 加载 CMS 后台路由
        if (file_exists(__DIR__ . '/../../routes/admin.php')) {
            $this->loadRoutesFrom(__DIR__ . '/../../routes/admin.php');
        }
    }
}
