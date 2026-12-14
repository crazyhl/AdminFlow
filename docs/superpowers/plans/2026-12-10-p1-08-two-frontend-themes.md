# P1-08 双前台主题 Implementation Plan

> **For agentic workers:** 本项目禁止自动 commit，执行时跳过提交步骤，完成本地测试与 Mago 后交给用户 Review。

**Goal:** 将 Profile Rail 与 Reading Room 落地为两个可切换的 CMS 前台主题，并补齐首页、文章/独立页、分类标签、归档、导航、评论、RSS 与 sitemap。

**Architecture:** 新增 `frontend_theme` 站点设置，`profile` / `reading` 两个主题共用发布数据服务，分别使用独立 Blade layout 与 CSS。公开控制器只读取已发布内容；评论线程沿用现有审核模型，公开 HTML 与 RSS/sitemap 不泄露草稿、撤回内容或待审评论。

**Tech Stack:** Laravel 13、Blade、Tailwind/Preline 后台、独立前台 CSS、htmx、PHPUnit、Mago。

## Global Constraints

- 不自动 commit 或 push。
- 前台两个主题视觉与后台 Nordic Minimal 物理隔离。
- 公开页面只展示 `published` 且 `published_at <= now()` 的文章；独立页面同样受发布规则约束。
- 评论仅展示 `approved` 与 `deleted` 占位，不展示邮箱、IP、user_id。
- RSS/sitemap 不得包含草稿、撤回内容、未发布页面或待审评论。
- 后台设置表单不使用原生复选框/下拉；主题选择使用定制 radio 卡片。
- 每次 PHP 修改后运行 `./vendor/bin/sail exec laravel.test ./vendor/bin/mago lint --fix --format-after-fix`。
- 测试使用 `./vendor/bin/sail artisan test`，MySQL 测试库 `adminflow_testing`。

---

### Task 1: 站点前台主题设置

**Files:**
- Create: `packages/cms/database/migrations/2026_12_10_000003_add_frontend_theme_to_cms_site_settings.php`
- Modify: `packages/cms/src/Models/SiteSettings.php`
- Modify: `packages/cms/src/Http/Controllers/SiteSettingsController.php`
- Modify: `packages/cms/resources/views/site/settings-form.blade.php`
- Test: `tests/Feature/SiteManagementTest.php`

**Interfaces:**
- Produces: `SiteSettings::$frontend_theme` (`profile`|`reading`)、`SiteSettings::THEME_PROFILE`、`SiteSettings::THEME_READING`。

- [ ] **Step 1: 写失败测试**

在 `SiteManagementTest::test_settings_persist...` 增加断言：默认 `profile`；提交 `frontend_theme=reading` 后持久化为 `reading`；提交非法值返回 `frontend_theme` 校验错误；HX 校验字段包含 `frontend_theme`。

- [ ] **Step 2: 运行测试确认失败**

Run: `./vendor/bin/sail artisan test --filter=SiteManagementTest`
Expected: FAIL，字段与常量不存在。

- [ ] **Step 3: 实现迁移、模型、控制器与表单**

迁移新增 `string('frontend_theme', 20)->default('profile')`。模型增加常量、fillable、docblock。控制器增加 `in:profile,reading` 校验与字段列表。表单增加“前台主题”radio 卡片，两个选项带说明，使用 `peer sr-only` 与 `peer-checked` 样式。

- [ ] **Step 4: 运行测试确认通过**

Run: `./vendor/bin/sail artisan test --filter=SiteManagementTest`
Expected: PASS。

---

### Task 2: 公开内容服务与路由

**Files:**
- Create: `packages/cms/src/Services/FrontendService.php`
- Create: `packages/cms/src/Http/Controllers/FrontendController.php`
- Create: `packages/cms/src/Http/Controllers/FeedController.php`
- Create: `packages/cms/src/Http/Controllers/SitemapController.php`
- Modify: `packages/cms/routes/public.php`
- Modify: `routes/web.php`
- Modify: `packages/cms/src/Providers/CmsServiceProvider.php`
- Test: `tests/Feature/FrontendTest.php`

**Interfaces:**
- Produces:
  - `FrontendService::theme(): string`
  - `FrontendService::settings(): SiteSettings`
  - `FrontendService::navigation(): Collection<int, NavigationItem>`
  - `FrontendService::homePosts(int $perPage = 8): LengthAwarePaginator`
  - `FrontendService::archivePosts(int $perPage = 30): LengthAwarePaginator`
  - `FrontendService::termPosts(TaxonomyTerm $term, int $perPage = 12): LengthAwarePaginator`
  - `FrontendService::urlFor(Post $post): string`
  - `FrontendService::view(string $page): string` → `adminflow-cms::themes.{theme}.{page}`
  - `FrontendService::comments(Post $post): array{roots, tree, canComment}`
- 路由名：`cms.home`、`cms.posts.show`、`cms.pages.show`、`cms.categories.show`、`cms.tags.show`、`cms.archive`、`cms.feed`、`cms.sitemap`。

- [ ] **Step 1: 写失败测试**

`FrontendTest` 覆盖：
1. 默认主题首页 `assertViewIs('adminflow-cms::themes.profile.home')`，切换 reading 后为 reading。
2. 首页只出现已发布文章，不出现草稿；置顶优先。
3. 文章详情成功，草稿 404；独立页走 `/pages/{slug}`，文章走 `/posts/{slug}`，类型错位 404。
4. 分类/标签只显示已发布文章，kind 错位 404。
5. 归档只显示已发布文章。
6. 导航只显示启用且有有效目标的项，未发布文章目标不显示。
7. RSS 返回 `application/rss+xml`，包含已发布文章，不含草稿。
8. sitemap 返回 `application/xml`，包含已发布文章/页面/有公开文章的分类标签，不含草稿。
9. 公开文章页包含评论区与已通过评论，不包含待审评论。

- [ ] **Step 2: 运行测试确认失败**

Run: `./vendor/bin/sail artisan test --filter=FrontendTest`
Expected: FAIL，路由/视图不存在。

- [ ] **Step 3: 实现服务、控制器、路由与 RSS/sitemap 视图**

`FrontendService` 统一查询已发布内容；导航过滤 `is_enabled`，站内目标仅保留已发布文章/页面；`urlFor()` 按 `PostType` 返回 `/posts/{slug}` 或 `/pages/{slug}`。控制器 `home/post/page/category/tag/archive` 使用 `FrontendService::view()` 返回主题视图。`routes/web.php` 移除 welcome `/`，由 CMS 公开路由接管。RSS/sitemap 使用独立 XML Blade，转义所有用户内容。

- [ ] **Step 4: 运行测试确认通过**

Run: `./vendor/bin/sail artisan test --filter=FrontendTest`
Expected: PASS。

---

### Task 3: Profile Rail 主题视图

**Files:**
- Create: `packages/cms/resources/views/themes/profile/layout.blade.php`
- Create: `packages/cms/resources/views/themes/profile/home.blade.php`
- Create: `packages/cms/resources/views/themes/profile/post.blade.php`
- Create: `packages/cms/resources/views/themes/profile/archive.blade.php`
- Create: `packages/cms/resources/views/themes/profile/taxonomy.blade.php`
- Create: `packages/cms/resources/views/themes/profile/navigation.blade.php`
- Create: `packages/cms/resources/views/themes/shared/comments.blade.php`
- Create: `packages/cms/resources/views/themes/shared/comment-node.blade.php`
- Create: `packages/cms/resources/css/frontend.css`
- Create: `packages/cms/resources/js/frontend.js`
- Modify: `vite.config.js`

**Interfaces:**
- Consumes: `FrontendService` 注入的 `$settings`、`$navigation`、`$posts`、`$post`、`$term`、`$tree`、`$roots`、`$canComment`。
- Produces: Profile Rail 所有前台页面；共享评论表单与评论树。

- [ ] **Step 1: 将 `design-demos/frontend/dir-2.html` 样式迁入 `frontend.css`**

作用域使用 `.theme-profile`，CSS 变量放在 `html[data-theme="dark"] .theme-profile`。保留暖纸、身份栏、细线文章流、日期列、移动端单列。

- [ ] **Step 2: 实现 layout 与页面**

`layout.blade.php` 输出 `data-theme="profile"`，加载 `@vite(['packages/cms/resources/css/frontend.css', 'packages/cms/resources/js/frontend.js'])`，包含 anti-FOUC 主题脚本、导航、主题按钮、toast 容器、footer。`home` 显示身份栏与置顶/最新文章；`post` 显示标题、日期、分类标签、封面、正文、共享评论；`archive` 按年份分组；`taxonomy` 显示分类/标签名与文章列表。

- [ ] **Step 3: 实现共享评论视图**

表单 `hx-post` 到 `cms.comments.store`，`hx-target="#comments-section"`，字段昵称/邮箱/正文；评论节点递归，深度最多 3 层，展示删除占位、博主徽标与回复；不输出邮箱。复用现有验证与限流。

- [ ] **Step 4: 运行 PHP 检查**

Run: `./vendor/bin/sail exec laravel.test ./vendor/bin/mago lint`
Expected: 无错误。

---

### Task 4: Reading Room 主题视图

**Files:**
- Create: `packages/cms/resources/views/themes/reading/layout.blade.php`
- Create: `packages/cms/resources/views/themes/reading/home.blade.php`
- Create: `packages/cms/resources/views/themes/reading/post.blade.php`
- Create: `packages/cms/resources/views/themes/reading/archive.blade.php`
- Create: `packages/cms/resources/views/themes/reading/taxonomy.blade.php`
- Create: `packages/cms/resources/views/themes/reading/navigation.blade.php`
- Modify: `packages/cms/resources/css/frontend.css`

**Interfaces:**
- Consumes: 与 Task 3 相同的公开数据契约。
- Produces: Reading Room 所有前台页面。

- [ ] **Step 1: 迁入 `dir-3.html` 样式**

作用域使用 `.theme-reading` 与 `html[data-theme="dark"] .theme-reading`。保留大标题、版本封面、编辑式文章流、右侧栏、移动端取消首字下沉。

- [ ] **Step 2: 实现 layout 与页面**

`layout.blade.php` 输出 `data-theme="reading"`，共享同一 `frontend.css` 与 `frontend.js`。首页 hero 取最新一篇，封面展示年份/序号；文章页大标题与正文；归档页年份分组；分类标签页标题与列表。

- [ ] **Step 3: 保持主题独立**

Profile 与 Reading 的页面模板互不 include 对方页面，只共享 `themes/shared/comments` 与公开服务数据。后台样式类不得进入前台。

---

### Task 5: 评论公开视图切换与回归

**Files:**
- Modify: `packages/cms/src/Http/Controllers/PublicCommentController.php`
- Test: `tests/Feature/PublicCommentTest.php`

**Interfaces:**
- Produces: 公开评论 HTMX 响应使用 `adminflow-cms::themes.shared.comments`，与前台主题一致。

- [ ] **Step 1: 更新控制器视图名**

`index`、`store`、`validationResponse` 统一返回 `adminflow-cms::themes.shared.comments`，数据仍为 `post/roots/tree/canComment`。

- [ ] **Step 2: 运行评论测试**

Run: `./vendor/bin/sail artisan test --filter=PublicCommentTest`
Expected: PASS，原有安全与分页断言保持。

---

### Task 6: 视觉验证与全量回归

**Files:**
- Modify: `packages/cms/resources/css/frontend.css`（按截图修正）
- Test: `tests/Feature/FrontendTest.php`

- [ ] **Step 1: 准备真实前台数据**

使用本地 Sail 数据库现有已发布文章、分类、标签、导航与评论；不足时通过后台或测试夹具补充，不编造前端内容。

- [ ] **Step 2: 浏览器截图检查**

启动 `./vendor/bin/sail up -d`，分别切换 `profile`/`reading`，截图首页、文章页、归档、分类页的 1440 宽与 375 宽，并检查深浅模式。发现溢出、断行或对比度问题立即修正 CSS。

- [ ] **Step 3: 全量测试**

Run: `./vendor/bin/sail artisan test`
Expected: 全部 PASS。

- [ ] **Step 4: Mago 全量检查**

Run: `./vendor/bin/sail exec laravel.test ./vendor/bin/mago lint --fix --format-after-fix`
Expected: 无错误；格式化后再跑一次 `mago lint`。

- [ ] **Step 5: 汇报并停止**

汇报改动文件、测试结果、截图位置与未提交状态；等待用户 Review，不执行 commit。

## Self-Review

- 覆盖：主题切换、首页、文章、独立页、分类标签、归档、导航、评论、RSS、sitemap、后台设置与测试均有任务。
- 类型一致：`SiteSettings::THEME_PROFILE` / `THEME_READING`，`FrontendService::view()` 返回 `adminflow-cms::themes.{profile|reading}.{page}`。
- 未包含自动 commit；符合项目 Git 约束。
