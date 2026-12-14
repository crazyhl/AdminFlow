# 文章封面与焦点裁剪 Implementation Plan

> **For agentic workers:** 本项目禁止自动 commit。完成后只做本地验证并等待 Review。

**Goal:** 为文章增加媒体封面、焦点裁剪参数、后台封面选择 UI，并让两个前台主题统一显示 16:10 列表封面。

**Architecture:** 保留 `cover_image_url` 兼容；新增 `cover_media_id` + 焦点 + alt。后台通过媒体库 `mode=cover` 选图，拖拽记录焦点百分比；前台共享 16:10 封面组件，列表使用缩略图，详情/hero 使用原图。

**Tech Stack:** Laravel 13、Blade、Tailwind/Preline、htmx、原生 Pointer Events、PHPUnit、Mago。

## Global Constraints

- 不自动 commit / push。
- 不生成裁切新文件，不生成响应式派生图。
- 列表封面统一 16:10，桌面 200×125，移动端占满宽度。
- Profile Rail 与 Reading Room 都显示列表封面。
- 旧 `cover_image_url` 文章无需迁移即可继续显示。
- 媒体删除后 `cover_media_id` 置空。
- 焦点值服务端限制 0–100；alt 输出转义。

---

### Task 1: 数据层

**Files:**
- Create: `packages/cms/database/migrations/2026_12_10_000004_add_cover_media_to_cms_posts.php`
- Modify: `packages/cms/src/Models/Post.php`

- [ ] 新增 `cover_media_id`（nullable UUID FK `cms_media` nullOnDelete）、`cover_focus_x/y`（unsignedTinyInteger default 50）、`cover_alt`（nullable string 255）。
- [ ] `Post` 增加 fillable、casts、`coverMedia()` 关系。
- [ ] 增加 `coverUrl()`、`coverThumbnailUrl()`、`coverPosition()`、`coverAlt()`。
- [ ] 焦点读取时 clamp 0–100；媒体优先于旧 URL。

### Task 2: 请求与写入

**Files:**
- Modify: `packages/cms/src/Http/Requests/PostRequest.php`
- Modify: `packages/cms/src/Services/PostDataResolver.php`
- Modify: `packages/cms/src/Services/Concerns/AppliesPostUpdates.php`

- [ ] 校验 `cover_media_id` 存在、焦点 0–100、alt 长度、`remove_cover` boolean。
- [ ] 创建写入媒体封面、焦点、alt；媒体存在时清空旧 URL。
- [ ] 更新时：
  - `remove_cover=1` 清空媒体、URL、焦点回 50、清空 alt；
  - `cover_media_id` 有值写入媒体并清空旧 URL；
  - 媒体为空且未移除时保留原封面。

### Task 3: 后台封面 UI

**Files:**
- Modify: `packages/cms/resources/views/posts/form.blade.php`
- Modify: `packages/cms/resources/views/media/picker.blade.php`
- Modify: `packages/cms/src/Http/Controllers/MediaController.php`
- Create: `packages/cms/resources/js/post-cover.js`
- Modify: `vite.config.js`

- [ ] 媒体 picker 支持 `mode=cover`，封面模式输出 `data-cover-pick` 与媒体 id/thumb/url/alt。
- [ ] 文章表单增加 16:10 封面预览、选择/移除/重置按钮、alt 输入、隐藏字段 `cover_media_id`、`cover_focus_x/y`、`remove_cover`。
- [ ] 新增封面选择弹窗，`hx-get` 带 `mode=cover`。
- [ ] `post-cover.js` 处理：
  - 选择媒体后更新预览与隐藏字段；
  - 移除封面；
  - 点击/拖拽预览设置焦点；
  - 焦点标记方向键微调；
  - 重置中心；
  - 初始化回显。

### Task 4: 前台列表与详情

**Files:**
- Create: `packages/cms/resources/views/themes/shared/cover-thumb.blade.php`
- Modify: `packages/cms/resources/css/frontend.css`
- Modify: `packages/cms/resources/css/theme-profile.css`
- Modify: `packages/cms/resources/css/theme-reading.css`
- Modify: `packages/cms/resources/views/themes/profile/home.blade.php`
- Modify: `packages/cms/resources/views/themes/profile/archive.blade.php`
- Modify: `packages/cms/resources/views/themes/profile/taxonomy.blade.php`
- Modify: `packages/cms/resources/views/themes/profile/post.blade.php`
- Modify: `packages/cms/resources/views/themes/reading/home.blade.php`
- Modify: `packages/cms/resources/views/themes/reading/archive.blade.php`
- Modify: `packages/cms/resources/views/themes/reading/taxonomy.blade.php`
- Modify: `packages/cms/resources/views/themes/reading/post.blade.php`
- Modify: `packages/cms/resources/views/posts/preview.blade.php`
- Modify: `packages/cms/src/Services/FrontendService.php`

- [ ] 共享 `cover-thumb`：有图输出 16:10 img + object-position；无图输出 16:10 占位。
- [ ] Profile Rail 文章条目扩展为日期 + 文本 + 200px 封面；archive/taxonomy 同步。
- [ ] Reading Room 文章流扩展为序号 + 文本 + 200px 封面；archive/taxonomy 同步。
- [ ] Reading Room hero 使用 `coverUrl()` + 焦点，保留 4:3。
- [ ] 文章详情使用 `coverUrl()` + 焦点，统一 16:10。
- [ ] 后台受保护预览同步使用媒体封面与焦点。
- [ ] 列表查询 eager load `coverMedia`。

### Task 5: 测试

**Files:**
- Create: `tests/Feature/PostCoverTest.php`
- Modify: `tests/Feature/FrontendTest.php`（如需要）

- [ ] 表单包含封面控件与 picker cover 模式。
- [ ] 创建/更新封面媒体、焦点、alt、remove_cover、旧 URL 保留与清除。
- [ ] 媒体删除后外键置空。
- [ ] 两主题列表显示媒体缩略图、焦点样式与占位。
- [ ] 详情/hero 使用媒体原图，媒体优先于旧 URL。
- [ ] 现有关闭评论、分页、发布隔离测试不回归。

### Task 6: 验证

- [ ] `./vendor/bin/sail artisan test`
- [ ] `./vendor/bin/sail exec laravel.test ./vendor/bin/mago lint --fix --format-after-fix`
- [ ] `./vendor/bin/sail exec laravel.test ./vendor/bin/mago lint`
- [ ] `./vendor/bin/sail npm run build`
- [ ] 浏览器截图检查：后台封面 UI、Profile/Reading 列表有图/无图、详情、hero、移动端。

## Self-Review

- 数据、写入、后台 UI、前台、测试、验证均有任务。
- 不包含自动 commit。
- 所有旧 URL 场景都有兼容与清除规则。
