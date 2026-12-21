# AdminFlow CMS SEO 技术优化设计

日期：2026-12-21；状态：待评审。范围选择：方案 A（基础技术 SEO）。

## 1. 背景与目标

当前 CMS 已服务端渲染两套前台主题、提供 RSS 与 sitemap，并有站点级 `seo_title` / `seo_description` 字段。但缺少页面级 SEO 文案、canonical、社交分享标签、robots 约束和结构化数据；两套主题分别维护 `<head>`。本任务补齐可验证的基础技术 SEO，不包含内容运营、外链、301 重定向（已记录暂缓）、多语言 hreflang 或全站性能重构。

目标：

- 每个公开页面输出唯一 `<title>`、description、canonical。
- 文章和独立页面可在后台单独设置 SEO 标题与描述，留空使用确定性回退。
- 输出 Open Graph、Twitter Card 与 JSON-LD 结构化数据。
- 后台、受保护预览和 HTML 片段端点明确禁止索引；提供 `robots.txt`。
- 两套主题复用同一个 `<head>` 输出片段；模板渲染期间不新增 SQL 查询。
- 不泄露草稿、撤回、未来发布内容或待审评论。

非目标：

- 不实现 301 重定向管理、旧 URL 修复或坏图清理。
- 不新增站点级默认分享图、搜索功能、视觉面包屑、批量 SEO 编辑。
- 不迁移到 Laravel Go（当前项目为 PHP Laravel 13；Laravel Go 0.x 为 beta，迁移不是 SEO 前置条件）。
- 不修改 Hugo 导入来源映射和导入指纹。

## 2. 方案选择

- A 基础技术 SEO（已选）：数据字段 + 共享 head + canonical/OG/Twitter/robots/JSON-LD/robots.txt/sitemap 完善 + 测试。
- B 极简自动生成：不加字段，只从现有标题/摘要/封面生成 meta；内容不可精细优化。
- C 完整 SEO 套件：含重定向管理、批量编辑、sitemap 索引、高级 schema 等，超出当前阶段。

选择 A：覆盖可落地且可验证的关键技术项，改动集中在 CMS 包与两套主题，不扩张到运营后台。

## 3. 数据与后台

### 3.1 内容 SEO 字段

新增迁移，向 `cms_posts` 增加可空字段：

- `seo_title`：字符串，最大 120 字符，位于 `summary` 后。
- `seo_description`：字符串，最大 250 字符。

更新 `Post` fillable/属性文档、`PostRequest` 规则与中文错误消息（`seo_title.max`、`seo_description.max`）、`PostDataResolver::resolveCreateAttributes`、`AppliesPostUpdates::updateBasicInfo`。更新时以 `array_key_exists` 语义处理，提交空值可清空为 `null`，未提交字段不被清除。Hugo 导入记录不回填这两个字段，保持可空并走回退。

后台文章/页面表单在“文章摘要”之后增加两个可选文本输入：

- “SEO 标题（可选，留空使用文章标题）”，`maxlength=120`。
- “SEO 描述（可选，留空使用摘要或正文自动提取）”，`maxlength=250`。

沿用现有表单控件样式和错误提示，不引入新交互组件。站点设置现有“默认 SEO 标题/描述”字段保留；为说明加简短辅助文字：默认 SEO 标题用于首页标题，默认 SEO 描述用于无内容级描述时的回退。

### 3.2 元信息生成

新增 `AdminFlow\CMS\Support\SeoMeta` 数据对象与 `AdminFlow\CMS\Services\SeoMetaBuilder`。Builder 只使用控制器已提供或已加载的模型、设置和分页器，不执行查询；输出标题、描述、canonical、robots、OG 类型、分享图与 JSON-LD 数据（发布时间/修改时间写入 JSON-LD）。控制器构造 `$seo` 后传入视图，模板只读取该对象，不在 Blade 内查询或调用服务。公开页面 `robots` 为空，不输出 `robots` meta（搜索引擎默认 index, follow）；仅索引控制页面输出 `noindex, nofollow`。

回退规则：

- `<title>`：
  - 首页：`cms_site_settings.seo_title`，为空用 `site_name`。
  - 文章/独立页面：`post.seo_title`（原样使用，不再追加站名），为空用 `"{title} · {site_name}"`。
  - 分类/标签：`"{name} · {site_name}"`；归档：`"归档 · {site_name}"`。
- description：
  - 文章/独立页面：`post.seo_description` → `post.summary` → 从 `body_html` 去标签、解码实体、折叠空白后的前 160 字符 → 站点 `seo_description` → `site_description`。
  - 首页/归档/分类/标签：站点 `seo_description` → `site_description`。
  - 所有输出折叠空白并限制最大 250 字符；空字符串不输出 meta 标签。
- canonical：
  - 首页/归档/分类/标签：对应命名路由的绝对 URL。仅当分页 `currentPage > 1` 时附加 `?page=N`，忽略其他查询参数；`?page=1` 归一为无参数。
  - 文章/独立页面：对应详情路由绝对 URL。
- 分享图：
  - 文章/独立页面使用 `coverUrl()`，转为绝对 URL；无封面不输出 `og:image`。`og:image:alt` 使用 `coverAlt()`。
  - 其他页面不输出分享图。
- OG/Twitter：
  - 输出 `og:type`（文章为 `article`，其余文章型页面为 `website`；独立页面用 `website`）、`og:site_name`、`og:title`、`og:description`、`og:url`（等于 canonical）。
  - 有图输出 `og:image`、`og:image:alt`；`twitter:card` 有图为 `summary_large_image`，无图为 `summary`；输出 `twitter:title`、`twitter:description`，有图时输出 `twitter:image`。
- JSON-LD：
  - 首页：`WebSite`（name、url、description）。
  - 文章：`BlogPosting`（headline、description、url、datePublished、dateModified、image（有封面时）、author、publisher）加 `BreadcrumbList`（首页 → 分类 → 文章；无分类时首页 → 文章）。`author` 使用 `{"@type":"Person","name":作者名}`，控制器在渲染前预加载 `author:id,name`；作者为空的已删用户记录省略 `author`，不写入“系统管理员”等虚构值。`publisher` 使用 `{"@type":"Organization","name":站点名称,"url":首页地址}`。
  - 独立页面：`WebPage` 加 `BreadcrumbList`（首页 → 页面标题）。
  - 分类/标签/归档：`CollectionPage` 加 `BreadcrumbList`（首页 → 当前页）。
  - JSON-LD 使用 UTF-8 JSON 并转义 `<`、`>`、`&`、单双引号，避免脚本正文逃逸；不输出空字段。

## 4. 视图与索引控制

- 新增共享片段 `themes/shared/head.blade.php`，输出 `<title>`、description、canonical、OG/Twitter、RSS alternate 链接和 JSON-LD。两套主题的 `layout.blade.php` 保留各自的字符集、viewport、csrf-token、Vite 资源，改为引用共享片段，消除 head SEO 重复。
- 后台布局 `adminflow-core::layouts.admin` 与登录页 `auth/login.blade.php` 增加 `<meta name="robots" content="noindex, nofollow">`，覆盖受保护预览等后台页面。
- 新增响应头中间件输出 `X-Robots-Tag: noindex, nofollow`：
  - 后台 `/admin`（核心路由组）与 `/admin/cms`（CMS 后台路由组）全部响应（含登录、后台页面、预览、编辑器预览端点）。
  - 公开评论路由（`GET posts/{slug}/comments`、`GET posts/{slug}/comments/{parent}/replies`、`POST posts/{slug}/comments`），覆盖 HTML 片段和评论提交响应。
- 新增 `robots.txt` 路由（宿主 `routes/web.php` 负责组合后台路径与 CMS sitemap）：`text/plain; charset=UTF-8`，内容包含 `User-agent: *`、`Allow: /`、`Disallow: /admin`、空行及绝对地址 `Sitemap: ...`。

## 5. Sitemap 与 RSS

- `SitemapController` 保持只包含已发布且发布时间不晚于当前时间的内容，不新增草稿、待审内容或评论片段。
- 为首页、归档、分类、标签补充 `lastmod`：
  - 首页取全部公开文章与独立页面的最大 `updated_at`。
  - 归档取全部公开文章的最大 `updated_at`。
  - 分类/标签取该词条关联公开文章的最大 `updated_at`，避免逐词条查询造成 N+1。
  - 空集合不输出 `lastmod`。
- 文章/页面继续使用现有 `updated_at`。
- RSS 保持现有公开范围；本次不调整字段结构。

## 6. 关键改动文件

- CMS 迁移：`packages/cms/database/migrations/2026_12_21_000001_add_seo_fields_to_cms_posts.php`
- CMS 模型/请求/服务：`Post.php`、`PostRequest.php`、`PostDataResolver.php`、`AppliesPostUpdates.php`、`SeoMeta.php`（新）、`SeoMetaBuilder.php`（新）
- CMS 控制器：`FrontendController.php`、`SitemapController.php`、`PublicCommentController.php`、`PostController.php`（预览端点响应头）
- CMS 视图：`posts/form.blade.php`、`site/settings-form.blade.php`、`themes/shared/head.blade.php`（新）、`themes/profile/layout.blade.php`、`themes/reading/layout.blade.php`、`posts/preview.blade.php`（若依赖共享布局则无需单独加 meta）
- Core：`packages/core/resources/views/layouts/admin.blade.php`、后台 noindex 中间件与 `packages/core/routes/admin.php`
- 宿主：`routes/web.php`（`robots.txt`）
- 测试：新增 `tests/Feature/SeoTest.php`，按需补充现有 `PostControllerTest`、`FrontendTest`、`SiteManagementTest`

## 7. 验证

自动化测试覆盖：

1. SEO 字段创建/更新/清空/超长校验；Hugo 导入记录 SEO 为空时回退正常。
2. 两套主题下首页、文章、独立页面、分类、标签、归档的 title、description 回退与覆盖；HTML 特殊字符正确转义；分享图绝对 URL。
3. canonical 去除非分页查询参数；分页第 2 页保留 `page=2`；第 1 页去掉 `page`。
4. OG/Twitter 标签完整；无封面时不输出图片标签且卡片类型正确。
5. JSON-LD 可被 `json_decode` 解析，类型与字段正确（含 `Person` 作者、`Organization` 发布者、无作者时省略），且不包含未发布内容。
6. 公开页面不输出 `robots` meta；后台页面与受保护预览包含 noindex meta；后台、评论 GET/POST 响应带 `X-Robots-Tag`。
7. `robots.txt` 文本、`sitemap.xml` lastmod 与未发布隔离；RSS 不变。
8. 现有“模板渲染期间无 SQL”测试继续通过，确保 SEO 数据准备不引入渲染期查询。

执行命令：

```bash
./vendor/bin/sail artisan test --compact tests/Feature/SeoTest.php
./vendor/bin/sail artisan test --compact tests/Feature/FrontendTest.php tests/Feature/PostControllerTest.php tests/Feature/SiteManagementTest.php
./vendor/bin/sail exec laravel.test ./vendor/bin/mago lint --fix --format-after-fix
```

不创建 commit，不推送；验证结果与剩余风险在完成报告说明。
