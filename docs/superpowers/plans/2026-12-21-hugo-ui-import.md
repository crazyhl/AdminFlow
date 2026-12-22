# Hugo 界面化导入实施计划

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** 在后台为 Hugo 导入提供独立两步向导：上传 ZIP 或填写服务器目录，先预检再确认同步导入，保留批次记录与 CLI。

**Architecture:** 延续小核心 + CMS 包结构；`ImportController` 负责两步向导与权限，`ImportArchiveService` 负责 ZIP 安全解压和临时目录生命周期，`HugoImportService` 共享锁与元数据；方向 2 视图使用现有后台组件。

**Tech Stack:** PHP、Laravel 13、Blade、MySQL、Laravel Sail、PHPUnit、Mago。

**Spec:** `docs/superpowers/specs/2026-12-21-hugo-ui-import-design.md`
**设计初稿:** `plans/design-demos/imports/dir-2.html`、`direction-approved.md`

## Global Constraints

- 不创建 commit，不推送；项目规则禁止自动提交。
- 不新增第三方依赖；CLI `cms:import-hugo` 保持可用；不改 Hugo 解析与导入指纹规则。
- 仅超级管理员可使用导入；`cms.import.view` 控列表/详情，新 Gate `cms.import.run` 控 create/preflight/review/apply。
- 上传 ZIP 只解压到 `storage/app/private/cms/imports/{uuid}`；拒绝路径穿越、绝对路径、符号链接、加密/非法条目与超限；源目录只读。
- 模板不查询、不调用服务；所有数据由控制器准备；沿用 `docs/admin-ui.md` 尺寸；禁止原生 `alert/confirm/prompt`；确认使用 `<x-admin::confirm-dialog>`。
- 每次代码完成运行 Mago：`./vendor/bin/sail exec laravel.test ./vendor/bin/mago lint --fix --format-after-fix`。

## Review Focus

- ZIP 内条目名称为 `../evil`、`/abs`、`C:\...`、symlink 或超限时不得写出目标目录，失败时临时目录清理干净。
- 单层包装目录（如 `blog/content/...`）与直接 `content/...` 两种 ZIP 结构都能识别；缺 `content/` 明确报错。
- 同一预检批次重复 apply、或并发两次提交时，只产生一个 apply 批次；被拒绝的一方得到可见错误。
- 服务器路径为相对路径、不存在、无 `content/`、不可读时返回字段错误且不创建批次。
- 上传来源在 apply 成功后临时目录被删除；未确认的遗留目录超过 TTL 在下次 create/preflight 时清理；路径来源永不删除。
- 预检不写文章/分类/标签/媒体；apply 后批次统计、审计日志、来源元数据与 `source_batch_id` 正确。
- 报告筛选 `action` 与分页 `page` 保留查询参数；未知动作回退全部；模板在无报告/空站时不报错。

---

### Task 1: 迁移、模型、配置与共享服务

**Files:**
- Create: `packages/cms/database/migrations/2026_12_21_000002_add_source_metadata_to_cms_import_batches.php`
- Modify: `packages/cms/config/adminflow-cms.php`（`import` 配置块）
- Modify: `.env.example`（新增 `CMS_IMPORT_UPLOAD_MAX_KB=51200`，放 `CMS_HUGO_PATH` 附近）
- Modify: `packages/cms/src/Models/ImportBatch.php`
- Create: `packages/cms/src/Exceptions/ImportInProgressException.php`
- Modify: `packages/cms/src/Services/HugoImportService.php`
- Create: `packages/cms/src/Services/ImportArchiveService.php`
- Test: `tests/Feature/ImportUiTest.php`（Task 1 先建服务测试可放 `tests/Feature/ImportArchiveTest.php`）

**Interfaces:**
- Migration columns: `source_type` string(16) default 'path'; `source_name` string(255) nullable; `source_batch_id` nullable foreignId self FK nullOnDelete + unique.
- `ImportBatch` constants `SOURCE_PATH='path'`、`SOURCE_UPLOAD='upload'`；方法 `sourceLabel(): string`、`sourceTypeLabel(): string`；fillable 含三新字段。
- `ImportArchiveService`: `store(UploadedFile $file): array{directory: string, filename: string}`；`cleanup(string $directory): void`；`pruneExpired(): void`。非法输入抛 `ValidationException`（字段 `archive`），失败清理临时目录。
- `ImportInProgressException extends RuntimeException`。
- `HugoImportService::run(string $sourcePath, bool $apply, ?User $author = null, string $sourceType = ImportBatch::SOURCE_PATH, ?string $sourceName = null, ?int $sourceBatchId = null): ImportBatch`；使用 `Cache::lock('adminflow-cms:import-hugo', 1800)` 非阻塞获取，失败抛 `ImportInProgressException('已有导入任务正在执行，请稍后再试')`，finally 释放；创建批次时写入新字段。

**Steps:**
1. 写迁移/模型/异常/配置；写测试验证旧 CLI 默认字段、元数据落库、锁互斥（可单独持锁再调用 assert 异常并释放）。
2. 实现 `HugoImportService` 元数据参数与锁，保持现有 `run($root,false)` 等调用兼容。
3. 实现 `ImportArchiveService`：
   - 配置读取 `config('adminflow-cms.import.upload_max_kilobytes')` 等；
   - 临时根 `Storage::disk('local')->path('cms/imports')`，token `Str::uuid()`；
   - 校验 ZIP、条目数量、解压总大小；跳过 `__MACOSX/`、`.DS_Store`；单一顶层目录含 `content/` 时剥离该前缀；
   - 拒绝空名/控制字符/绝对路径/盘符/`..`/符号链接/非普通文件/加密或读取失败；
   - 解压后必须存在 `content/` 目录；`cleanup` 防越界；`pruneExpired` 按目录 mtime 清理过期目录；
   - 文件名清理为 basename + 去控制字符。
4. 写 ZIP 安全测试：合法 ZIP（直根与单层包装）、缺 content、`../`、`/abs`、symlink、非法文件、超限配置（改 config 临时值）、清理与 pruneExpired 过期目录。用 PHP `ZipArchive` 构造夹具到 `storage_path('framework/testing/...')`，tearDown 清理。
5. 运行新测试与 `ImportArchiveTest`，Mago。

### Task 2: 权限、路由与控制器两步流程

**Files:**
- Modify: `packages/cms/src/Providers/CmsServiceProvider.php`（`Gate::define('cms.import.run', ...)` superadmin）
- Modify: `packages/cms/routes/admin.php`
- Modify: `packages/cms/src/Http/Controllers/ImportController.php`
- Test: `tests/Feature/ImportUiTest.php`

**Interfaces:**
- 路由名：`admin.cms.imports.create`（GET `imports/create`）、`preflight`（POST `imports/preflight`）、`review`（GET `imports/{batch}/review`）、`apply`（POST `imports/{batch}/apply`）；保留 `index`、`show`，静态段在 `{batch}` 前。
- `ImportController` 构造注入 `HugoImportService`、`ImportArchiveService`；列表/详情 `Gate::authorize('cms.import.view')`，其余 `cms.import.run`。
- `create`: 调 `pruneExpired()`；传 `defaultPath`（config import.source_path 字符串或 null）、`uploadMaxKb`。
- `preflight`: 校验 `source_type ∈ {upload,path}`、`archive required_if upload nullable file mimes:zip max:{uploadMaxKb}`、`source_path required_if path nullable string max:500`。上传用 `store()`，路径校验绝对路径 `/`、`trim`、目录存在且 `content/` 可读；不重要字段错误用中文消息（来源、ZIP 压缩包、服务器目录）。服务 dry-run：`run($path, false, null, $type, $name)`；失败清理上传目录并把错误放回对应字段；成功 `redirect()->route('admin.cms.imports.review', $batch)`。
- `review(Request, ImportBatch)`：校验 gate 与 batch 为 `dry_run/completed`；若已有 `source_batch_id=$batch->id` 的 apply 批次，重定向到该 apply 的 show 并 flash 信息；若源目录缺失重定向 create 并 flash 错误；报告按 `action`（all/created/updated/skipped/conflict/failed，非法回退 all）过滤，每页 30 条 `LengthAwarePaginator` 保留 `action` 查询；传 `batch/report/action`。
- `apply(Request, ImportBatch)`：校验 gate、batch 条件、已执行检查、源目录存在；当前用户 `Auth::user()`；调用 `run($path, true, $user, $sourceType, $sourceName, $batch->id)`；成功时若 upload 清理 `batch->source_path`、`AuditLogger::record('cms.import.batch', $applyBatch, ['stats'=>$applyBatch->stats], $user->id)`、重定向 show($applyBatch) 并 flash 摘要；捕获 `ImportInProgressException|InvalidArgumentException` 回 back/session error；其他异常按现有语义不吞。
- `show`/`index` 保持现有行为，视图准备 `sourceLabel` 可用。

**Steps:**
1. 写权限与流程 Feature 测试（先失败）：编辑者访问四个新路由 403；超级管理员 create 200；上传 ZIP 预检 302 → review 200 且 `cms_posts` 0；路径来源预检成功；非法路径/缺 content 返回字段错误且不建批次；审核页仅 dry_run completed、重复 apply 被拒、源过期跳 create；apply 后生成 apply 批次（source_batch_id、source_type/name、user_id）、内容入库、审计日志、上传临时目录删除；报告筛选分页 query 保持；锁冲突返回错误。
2. 加 Gate/路由/控制器实现；修复测试通过。
3. 运行 `tests/Feature/ImportUiTest.php` 以及现有 `HugoImportCommandTest`、`HugoImportDryRunTest`、`HugoImportApplyTest`、`ImportReportTest`。

### Task 3: 方向 2 视图与交互

**Files:**
- Modify: `packages/cms/resources/views/imports/index.blade.php`
- Modify: `packages/cms/resources/views/imports/show.blade.php`
- Create: `packages/cms/resources/views/imports/create.blade.php`
- Create: `packages/cms/resources/views/imports/review.blade.php`
- Create if needed: `packages/cms/resources/views/imports/partials/step-header.blade.php`、`report-table.blade.php`
- Possibly JS: 复用内联少量脚本（或 `packages/cms/resources/js/imports.js` 并在视图 `@vite` 引入；不引入依赖）

**UI 要求（对齐 `dir-2.html` 与 `docs/admin-ui.md`）：**
- `create`：面包屑/标题「新建 Hugo 导入」；步骤条 1 选择来源（active）— 2 预检与确认；来源切换为两个单选卡片/分段（上传 ZIP / 服务器目录），保持原生 radio sr-only + peer 样式；上传区支持选择文件、显示文件名与大小（JS 更新）、最大 50MB 提示；路径输入默认 `defaultPath`，说明需绝对路径和 `content/`；主按钮「开始预检」，提交时禁用并改文案「预检中…」；显示 `@error`；提供返回批次列表链接。
- `review`：步骤条 1 完成 — 2 预检与确认 active；两栏 `xl:grid-cols-[minmax(0,1fr)_17rem]`，主栏来源摘要（`sourceTypeLabel` + `sourceLabel` + 批次号/时间）+ 预检结果面板（未写入提示、统计卡、动作筛选 chips 链接、报告表格、分页）；右栏写入摘要（分类/标签/媒体/警告，待写入动作统计）与主按钮「确认导入 N 项」触发 `<x-admin::confirm-dialog>`；对话框 form POST 到 apply，文案含「不会覆盖已人工修改内容，冲突跳过，同步执行期间请勿关闭页面」。无原生 alert/confirm。空报告显示空态。
- `index`：说明改为上传 ZIP/目录并预检确认；actions 加主按钮「新建导入」链接 create；来源列显示 `sourceLabel()` 及来源类型 badge；其余表格统计/分页保留。
- `show`：来源位置显示 `sourceLabel()`（或加 type）；保留现有统计与逐文件表；可保留返回列表。
- 所有按钮/字号/间距按 `docs/admin-ui.md`（表格单元格 px-4 py-3.5，按钮 h-8/px-3 等），深浅色类齐全；窄屏单列不溢出。
- 不在 Blade 查询、不调服务。

**Steps:**
1. 更新视图与脚本；用 Feature 测试断言页面包含关键文案、表单 action、csrf、source 字段、`data-hs-overlay` 确认按钮、筛选链接、分页链接、错误消息。
2. 手工在 Sail 浏览器/HTTP 检查 create/review 实际渲染；`npm run build` 通过。
3. Mago 检查。

### Task 4: 全量验证、迁移与交付报告

- 本地开发库执行 `./vendor/bin/sail artisan migrate --no-interaction` 并确认状态。
- 运行：
  ```bash
  ./vendor/bin/sail artisan test --compact tests/Feature/ImportUiTest.php tests/Feature/ImportArchiveTest.php
  ./vendor/bin/sail artisan test --compact tests/Feature/HugoImportCommandTest.php tests/Feature/HugoImportDryRunTest.php tests/Feature/HugoImportApplyTest.php tests/Feature/ImportReportTest.php
  ./vendor/bin/sail artisan test --compact
  ./vendor/bin/sail npm run build
  ./vendor/bin/sail exec laravel.test ./vendor/bin/mago lint --fix --format-after-fix
  ./vendor/bin/sail exec laravel.test ./vendor/bin/mago lint
  ```
- 记录退出码、测试数与 Mago 输出；不 commit、不 push；检查 diff 仅任务范围。
