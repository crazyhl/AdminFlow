# P1-09 Hugo 内容导入设计

日期：2026-12-13
状态：已获用户确认，可进入实施计划
范围基线：[第一阶段开发范围](../../../plans/第一阶段开发范围.md) P1-09

## 1. 目标与背景

把个人 Hugo 博客 `https://www.cimple.ink/` 的内容迁入 AdminFlow CMS，保留文章正文、标题、发布时间、草稿状态、分类、标签、摘要与可用图片；重复执行不重复创建，不覆盖 CMS 中已修改的内容。

真实源目录：`/Users/haoliang/blog_new`。已盘点：

- `content/posts` 130 篇，全部 YAML front matter。
- 20 个原始分类、68 个原始标签；8 篇多分类；1 篇 `draft: true`。
- 无 Hugo shortcode；13 篇含原始 HTML；图片全部是外链。
- `static/` 只有 favicon，没有本地文章图片。
- 旧 URL：`/posts/<slug>/`、`/categories/<term>/`、`/tags/<term>/`、`/archives/`，与 CMS 公开路由结构一致。
- 5 篇没有 `slug`，Hugo 按文件名生成 URL。

用户决定：**不处理任何 301**；保留中文分类/标签 slug；多分类第一个作分类，其余并入标签；按本设计重新整理现有分类与标签；无 `<!--more-->` 时按规则生成摘要。

## 2. 非目标

- 不做 301 重定向、旧域名切换或线上部署。
- 不迁移 Hugo 主题、布局、菜单、站点参数和静态资源构建产物。
- 不把远程图片下载进媒体库；外链默认原样保留。
- 不实现后台上传 Hugo 源目录或网页触发导入。
- 不迁移旧评论（源仓库没有评论数据）。
- 不改变文章发布、预览、评论等既有业务规则。

## 3. 方案选择

| 方案 | 内容 | 取舍 |
|---|---|---|
| A（采用） | `cms:import-hugo` 命令，默认预检，`--apply` 写入；批次与明细入库，后台只读报告页 | 长任务不占 Web 请求；可审计、可复查；实现量适中 |
| B | 纯命令输出 JSON/Markdown 报告文件 | 最快，但后台没有批次记录，不符合后台管理底座定位 |
| C | 后台上传源目录或点按钮导入 | 交互直观，但 Web 超时、路径暴露与权限风险高 |

采用 A。导入是运维操作，命令执行；后台只负责查看历史批次和失败/冲突清单。

## 4. 数据模型

### 4.1 `cms_posts` 新增字段

| 字段 | 类型 | 说明 |
|---|---|---|
| `source_id` | `varchar(191) nullable unique` | 源文件相对路径，如 `posts/foo.md`，唯一去重键 |
| `source_hash` | `char(64) nullable` | 上次导入时源文件内容的 SHA-256 |
| `imported_hash` | `char(64) nullable` | 上次导入写入 CMS 后内容指纹的 SHA-256，用于识别 CMS 后续人工修改 |
| `source_modified_at` | `timestamp nullable` | 源 front matter 的 `updated` 或文件修改时间，供报告参考，不参与业务排序 |

`imported_hash` 的计算输入固定为：`title`、`slug`、`summary`、`body_markdown`、`type`、`status`、`published_at`（统一 UTC 格式）、`category_id`、排序后的 `tag_ids`、`cover_image_url`、`cover_media_id`。按固定键序序列化为 JSON 后取 SHA-256。`lock_version`、`updated_at`、`created_at` 不参与。

### 4.2 `cms_import_batches`

| 字段 | 类型 | 说明 |
|---|---|---|
| `id` | bigint | 主键 |
| `mode` | `varchar(16)` | `dry_run` 或 `apply` |
| `status` | `varchar(16)` | `completed` 或 `failed`（命令整体异常） |
| `source_path` | `varchar(500)` | 本次导入的源根目录 |
| `user_id` | bigint nullable | 触发命令时使用的作者/操作者 |
| `stats` | json | 总数、创建、更新、跳过、冲突、失败、警告、分类数、标签数、图片数 |
| `report` | longText/json | 逐文件明细数组 |
| `started_at` / `finished_at` | timestamp | 批次时间 |

逐文件明细结构：

```json
{
  "source_id": "posts/foo.md",
  "title": "文章标题",
  "action": "created|updated|skipped|conflict|failed",
  "post_id": 12,
  "slug": "foo",
  "messages": ["..."]
}
```

不新建导入明细表；单批 130 条量级，JSON 足够支撑报告页。后续量级变大再拆表。

### 4.3 分类与标签

不新增表。沿用 `cms_terms` 与 `cms_post_tags`。导入时按 `kind + slug` 复用已有词条。

放宽标签/分类 slug 校验：由仅允许 `[a-z0-9-]` 改为允许小写拉丁字母、中文等无大小写字母、数字、下划线、连字符，继续拒绝大写拉丁字母、空白和路径片段：

```text
/^(?!.*\p{Lu})[\p{L}\p{N}_]+(?:-[\p{L}\p{N}_]+)*$/u
```

长度上限沿用现有 `max:72`。后台表单提示同步改为「可使用小写字母、中文、数字、下划线和连字符」。这允许 `/categories/运维/`、`/tags/客户端/` 这类旧地址继续可用。

## 5. 分类与标签整理

### 5.1 分类映射

整理后 11 个分类。导入时按下列别名归并，名称与 slug 使用目标分类名。

| 目标分类 | 原始分类 |
|---|---|
| PHP | `php`、`PHP` |
| 生活 | `生活`、`影视` |
| 运维 | `运维`、`技巧`、`Docker` |
| Golang | `Golang` |
| 前端 | `前端` |
| 开发随笔 | `开发碎碎念`、`开发感悟` |
| 算法 | `算法`、`leetcode` |
| 架构设计 | `架构设计`、`设计模式` |
| 读书笔记 | `读书笔记` |
| 数据库 | `MySql`、`Redis` |
| Java | `java` |

无分类文章的补充映射：

| 源文件 | 分类 |
|---|---|
| `posts/20200411利用Jenkins+Github自动部署hugo博客.md` | 运维 |
| `posts/2021年01月12日 迟来的年终总结以及最近的一些思考.md` | 生活 |
| `posts/2024 年 11 月 23 日为什么软件在上线后或者添加新模块后总会发现新问题.md` | 开发随笔 |

多分类规则：第一个分类作为 CMS 分类；第二个及后续分类经映射后作为标签追加，去重。例：

- `前端` + `react` → 分类 `前端`，标签 `react`
- `PHP` + `算法` → 分类 `PHP`，标签 `算法`
- `php` + `运维` → 分类 `PHP`，标签 `运维`
- `设计模式` + `Golang` → 分类 `架构设计`，标签 `Golang`

### 5.2 标签别名

只做去重、纠错与大小写统一，不强行合并语义不同的标签。

| 原始标签 | 目标标签 |
|---|---|
| `IOC`、`DI`、`Container`、`容器`、`控制反转`、`依赖注入` | 依赖注入 |
| `面向切面编程` | AOP |
| `归并排序` | 排序 |
| `mysql update` | MySQL |
| `docker`、`docker hub`、`Docker hub` | Docker |
| `docker-compose` | Docker Compose |
| `Lomboks` | Lombok |
| `debain` | Debian |
| `spl_autoload_register`、`自动加载` | 自动加载 |
| `匿名函数`、`闭包` | 闭包 |

其余标签保留，包括系列标签 `Typecho 源码分析`、`Let's Build A Forum with Laravel and TDD`、`php 细节补全`、`laravel-modules`、`filament`、`filament-modules`、`livewire` 等。整理后预计 57 个标签。

分类/标签名称超过现有长度限制时，截断到 60 字符并记警告；slug 由名称生成，正常数据不会触发。

## 6. 导入流程

### 6.1 命令接口

```bash
php artisan cms:import-hugo /Users/haoliang/blog_new --dry-run
php artisan cms:import-hugo /Users/haoliang/blog_new --apply
php artisan cms:import-hugo /Users/haoliang/blog_new --apply --author=admin@example.com
```

- 路径参数可选，默认读 `config('adminflow-cms.import.source_path')`；都没有时命令失败并提示传入路径。
- 默认就是预检；`--dry-run` 显式声明。`--apply` 才写文章、分类、标签和媒体。
- `--author=` 按邮箱找管理员；缺省取第一个超级管理员。找不到作者时预检照常完成并提示，`--apply` 失败退出。
- 命令输出汇总表，并打印批次 ID 与后台报告链接（有路由时）。

### 6.2 文件发现与解析

- 读取 `<root>/content/posts/**/*.md` 与 `<root>/content/pages/**/*.md`。
- 只支持 YAML front matter（`---`）。TOML（`+++`）或缺少 front matter 的文件记为失败，不猜测。
- 使用 `Symfony\Component\Yaml\Yaml::parse` 解析 front matter。解析异常记失败并继续下一文件。
- 跳过隐藏文件、`.DS_Store`、非 `.md` 文件；目录不存在记批次失败。
- 源目录只读，不修改、不删除、不移动任何源文件。

`source_id` 为相对 `content/` 的路径，统一使用 `/` 分隔，例如 `posts/foo.md`、`pages/about.md`。同一路径重复导入视为同一内容。

### 6.3 字段映射

| Hugo | CMS |
|---|---|
| `title` | `title`，缺失时用文件名去扩展名，并记警告 |
| `slug` | `slug`，缺失时用文件名主干；统一经 Hugo 风格 slug 化 |
| `date` / `publishDate` | `published_at`，按原时区解析后存 UTC |
| `draft: true` | `status = draft`；其余 `status = published` |
| `type` | `content/posts` → `post`；`content/pages` → `page` |
| `summary` | `summary`，优先使用 |
| `categories` | 第一个作分类，其余并入标签 |
| `tags` | 标签 |
| `updated` / 文件修改时间 | `source_modified_at` |
| `cover` / `cover_image` / `featuredImage` / `images[0]` | 封面；远程地址写 `cover_image_url`，本地图片导入媒体库并写 `cover_media_id` |

`canonicalURL`、`aliases`、`weight`、`toc`、`subtitle`、`translate_title`、`collections` 等未映射字段不写入业务字段，报告中按需提示，不视为失败。

### 6.4 Slug 规则

保持旧地址优先：

- front matter 有 `slug` 时以它为输入；没有时用文件名主干。
- 应用 Hugo 风格 slug 化：转小写；空白转连字符；删除除 Unicode 字母、数字、`.`、`_`、`-` 之外的字符；合并连续连字符并去掉首尾连字符；保留结尾的 `.`（真实数据中存在 `...table.` 这类地址）。
- 结果为空时用 `Str::uuid()` 兜底并记警告。
- 与已有文章冲突时：若属于同一 `source_id`，按更新/冲突规则处理；若属于其他文章，记冲突并跳过，绝不覆盖。
- 不生成 301；旧地址能否继续命中取决于 slug 是否保留，报告列出 slug 变化项。

### 6.5 摘要

1. front matter `summary` 非空 → 直接使用。
2. 正文包含 `<!--more-->`（忽略空格和大小写）→ 取标记前内容。
3. 无 more → 取第一个非标题段落；剥掉代码块、行内代码、图片、链接目标、HTML 标签和 Markdown 标记，保留纯文本；不足 60 字时继续追加后续段落，最多约 150 字。
4. 仍无有效文字 → 留空，由前台现有正文截断兜底。
5. 正文 Markdown 原样保存，不删除 `<!--more-->`；渲染时现有 HTML 净化逻辑会去掉注释。

### 6.6 图片

- 扫描 Markdown 图片语法和 `<img src>`。
- `http://`、`https://`、`data:` 开头保持原样。
- 相对路径按顺序解析：文章所在目录 → `content/` → `static/`。真实数据中未发现可导入本地图片，但能力必须实现并测试。
- 命中文件后通过 `MediaService` 导入媒体库，正文引用替换为 CMS 媒体公开地址；同一文件按 SHA-256 复用。
- 找不到本地文件时保留原引用并记警告，不中断整篇导入。
- HTML `<img>` 因现有渲染会剥离原始 HTML，记警告即可。

### 6.7 幂等、更新与冲突

对每个源文件：

1. 解析并构建目标字段与 `source_hash`（源文件字节 SHA-256）。
2. 按 `source_id` 查已有文章。
3. **不存在** → `created`。
4. **存在且 `source_hash` 相同** → `skipped`，不触碰 CMS 数据。
5. **存在且源文件已变化**：
   - 重新计算 CMS 当前内容指纹，与 `imported_hash` 比较。
   - 相同 → 源文件变化但 CMS 未人工修改，执行 `updated`。
   - 不同 → CMS 已人工修改，记 `conflict` 并跳过，保留 CMS 版本。
6. 任何异常（slug 冲突、解析失败、媒体失败等）记 `failed` 或 `conflict`，继续处理下一文件。

`--apply` 逐文件事务提交；单篇失败不回滚其他文章。分类、标签和媒体在各自事务或幂等 upsert 中处理。

### 6.8 批次与审计

- 每次命令（包括 dry-run）写入一条 `cms_import_batches`。
- `--apply` 额外写审计日志 `cms.import.apply`，记录批次 ID 与统计，不记录正文、邮箱等敏感内容。
- 命令异常终止时批次标记 `failed`，已完成文件仍保留在报告中。

## 7. 后台报告页

- 路由：`GET /admin/cms/imports`、`GET /admin/cms/imports/{batch}`。
- 权限：新增 Gate `cms.import.view`，仅超级管理员；侧边栏「Hugo 导入」菜单项排序 70。
- 列表：时间、模式、状态、总数、创建、更新、跳过、冲突、失败、警告。
- 详情：统计卡片 + 逐文件表格；显示标题、动作徽标、slug、消息。只读，不提供删除或重跑按钮。
- HTMX 不作为必需；保持普通页面即可，避免长报告分页复杂化。

## 8. 配置

在 `packages/cms/config/adminflow-cms.php` 增加：

```php
'import' => [
    'source_path' => env('CMS_HUGO_PATH'),
    'summary_length' => 150,
    'category_map' => [/* 5.1 表 */],
    'tag_map' => [/* 5.2 表 */],
    'uncategorized' => [/* 3 篇源文件 → 分类 */],
],
```

`.env.example` 增加 `CMS_HUGO_PATH=` 注释示例，不写入真实本机路径。

## 9. 安全与边界

- 导入只读源目录；不执行源内容中的任何代码、shortcode、Blade 或脚本。
- 源正文按不可信输入处理：Markdown 原文入库，渲染沿用现有 `MarkdownService`，不新增 HTML 放行。
- 分类/标签 slug 放宽 Unicode 后仍通过 URL 编码访问；禁止 `/`、`.`、`.` 路径片段和空白，避免路由冲突。
- 后台报告只对超级管理员开放。
- 命令不写入密钥、完整邮箱或正文到审计日志。
- 不覆盖应用文件；媒体仍走现有目录与校验。

## 10. 测试

- 单元：slug 化（含中文、em dash、结尾点、空格、文件名兜底）、摘要提取（more、无 more、代码块、纯图片、无有效文本）、front matter 解析。
- 功能（使用临时夹具目录，真实源目录不进入测试）：
  - dry-run 不写文章/分类/标签/媒体，但写批次。
  - apply 创建文章、分类、标签、多分类转标签、中文 slug。
  - 重复 apply 幂等，全部 skipped。
  - 源文件变化且 CMS 未改 → updated。
  - 源文件变化且 CMS 已改 → conflict，CMS 内容保留。
  - slug 被其他文章占用 → conflict，不覆盖。
  - 本地图片导入并替换引用；远程图片保留。
  - 原始 HTML / shortcode / TOML front matter 产生警告或失败报告。
- 后台：超级管理员可看列表与详情；普通管理员 403。
- 使用 Sail + MySQL 执行全部测试与 Mago 检查。

## 11. 验收

1. `/Users/haoliang/blog_new` 预检产出 130 篇统计，不写业务数据。
2. `--apply` 后 130 篇文章、11 个分类、约 57 个标签正确入库；1 篇草稿保持草稿。
3. 第二次 `--apply` 不重复创建、不覆盖任何内容。
4. CMS 修改过的文章再次导入被标记冲突并保留 CMS 版本。
5. 中文分类/标签可访问，旧 slug 保留，无 301。
6. 后台 `/admin/cms/imports` 可查看批次与逐文件结果。
7. 相关测试通过，Mago 检查通过；真实迁移结果写入交付报告，未验证项不得标记通过。
