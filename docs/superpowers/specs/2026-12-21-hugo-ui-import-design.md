# Hugo 界面化导入设计

日期：2026-12-21；状态：待确认。UI 方向：已选方向 2「独立两步向导页」。

## 1. 目标与已确认决策

在现有 `/admin/cms/imports` 批次记录页上补齐界面化导入：超级管理员上传 Hugo 源目录 ZIP 或填写服务器目录，先执行预检，核对统计与逐文件结果后再确认同步导入。

已确认：
- 来源：浏览器上传 ZIP 与服务器目录路径都支持。
- 执行：预检后确认，请求内同步完成；不引入队列或 worker。
- UI：独立两步向导页（`imports.create` → `imports.review` → 新批次详情），沿用 Nordic Minimal 后台界面。
- CLI `cms:import-hugo` 继续可用，共享 `HugoImportService` 与批次记录。
- 沿用超级管理员权限；不开放给普通编辑者。

非目标：队列/后台进度、拖拽上传目录、导入回滚/撤销、在线编辑 Hugo 源文件、修改 Hugo 解析与导入指纹规则、旧地址 301 修复。

## 2. 方案比较

- 方向 1 同页工作台：列表页内嵌工作台，入口短但报告与列表拥挤，未选。
- **方向 2 独立两步向导页（已选）**：选择来源与预检确认分开，报告和写入摘要空间充足，风险边界清晰。
- 方向 3 右侧抽屉：保留列表但 520px 抽屉不足以承载逐文件报告，未选。

## 3. 权限与路由

新增 Gate `cms.import.run`（仅超级管理员），`cms.import.view` 仍控制列表与详情查看。所有导入读写路由保留 `web`、`admin.auth`、`NoIndex` 中间件并加 CSRF。

在 `packages/cms/routes/admin.php` 的 `imports` 路由组新增：

- `GET imports/create` → `ImportController@create`，名称 `admin.cms.imports.create`
- `POST imports/preflight` → `ImportController@preflight`，名称 `admin.cms.imports.preflight`
- `GET imports/{batch}/review` → `ImportController@review`，名称 `admin.cms.imports.review`
- `POST imports/{batch}/apply` → `ImportController@apply`，名称 `admin.cms.imports.apply`
- 既有 `GET imports/{batch}` 详情保持只读；`GET imports` 列表增加「新建导入」入口。

`preflight` 与 `apply` 必须校验 `cms.import.run`；`create/review` 校验 `cms.import.run`（同时也是查看权限）；列表/详情保持 `cms.import.view`。普通编辑者仍 403。

## 4. 数据模型与来源记录

新增迁移修改 `cms_import_batches`：

- `source_type`：`string(16)`，默认 `path`，取值 `path` / `upload`。已有记录视为 `path`。
- `source_name`：`string(255)`，nullable。上传 ZIP 保存客户端原始文件名（清理控制字符并 basename）；路径来源保存填写路径。
- `source_batch_id`：nullable 自关联 FK（`cms_import_batches.id`，`nullOnDelete`），带唯一索引。`apply` 批次指向它所确认的 `dry_run` 批次，防止同一预检被重复执行。CLI 创建的批次该字段为空。

`ImportBatch` 增加常量 `SOURCE_PATH='path'`、`SOURCE_UPLOAD='upload'`，fillable 加入新字段，提供 `sourceLabel(): string`（`source_name ?: source_path`）与 `sourceTypeLabel()`（上传 ZIP / 服务器目录）。列表、详情和审核页只显示 `sourceLabel()` 作为来源；上传的临时绝对路径不在界面展示。

`HugoImportService::run()` 增加可选元数据参数（保持向后兼容）：`sourceType`、`sourceName`、`sourceBatchId`。CLI 不传时沿用默认 `path`/null；控制器传入来源元数据。`source_path` 仍保存服务实际读取的目录绝对路径。

## 5. 上传 ZIP 与服务器路径

### 5.1 配置

在 `packages/cms/config/adminflow-cms.php` 的 `import` 下新增：

- `upload_max_kilobytes`：环境 `CMS_IMPORT_UPLOAD_MAX_KB`，默认 `204800`（200 MB）；Sail 本地 PHP 配置同步提供 210 MB `upload_max_filesize` / 220 MB `post_max_size` 余量。前端校验用同一值；PHP 的 `upload_max_filesize`/`post_max_size` 仍为硬上限，超限由 Laravel 返回 413/校验错误，README 或表单提示说明。
- `archive_max_entries`：默认 `20000`。
- `archive_max_kilobytes`：默认 `512000`（解压后 500 MB，为 200 MB ZIP 预留解压余量）。
- `temporary_ttl_hours`：默认 `24`。

### 5.2 上传安全解压

新增 `ImportArchiveService`（CMS 包）：

1. 校验 `source_type`、文件存在且为合法 ZIP（`mimes:zip` 或实际 ZIP 检查），原始文件名清理为 basename、去除控制字符。
2. 使用 `ZipArchive` 写入 `local` 盘 `cms/imports/{uuid}`（`Storage::disk('local')->path(...)`）。不接受符号链接条目、加密条目、绝对路径、含 `..` 的路径、Windows 盘符路径或超限条目/总解压大小；发现即删除临时目录并返回字段校验错误。
3. 忽略 `__MACOSX/` 与 `.DS_Store`；若 ZIP 内所有条目都位于单一顶层目录且该目录下存在 `content/`，则去掉这一层前缀提取；否则直接提取。提取后必须存在 `{dir}/content` 目录，才能作为 Hugo 源根目录。
4. 返回 `{directory, filename}`；任何失败都不保留临时目录。
5. 提供 `cleanup(string $directory)`，只允许删除 `Storage::disk('local')` 下 `cms/imports/` 前缀内的目录；提供 `pruneExpired()` 清理超过 `temporary_ttl_hours` 的遗留目录，在 `create` 或 `preflight` 时机会执行，不依赖 scheduler/queue。
6. 导入成功后清理该次上传临时目录；导入失败或预检完成但未确认时保留到 TTL 过期。源目录始终只读，不修改源文件。

### 5.3 服务器目录

`source_path` 必须为去除首尾空白后的非空字符串、最大 500 字符，且是 PHP 运行环境可读的已存在目录；目录下必须存在 `content/` 子目录。不调用 shell，不修改或删除源目录。路径无效时返回表单错误，不创建批次。

## 6. 两步流程

### 6.1 Step 1：`create` 与 `preflight`

`GET create` 展示步骤指示「1 选择来源 → 2 预检与确认」、来源切换（上传 ZIP / 服务器目录）、文件选择或路径输入（路径默认值取 `adminflow-cms.import.source_path`）、主按钮「开始预检」。上传来源在未选择 ZIP 前按钮禁用；服务器目录模式在路径为空时禁用。

点击「开始预检」后由前端用 XMLHttpRequest 提交 multipart 表单到 `POST imports/preflight`（携带 `X-Import-Progress: 1` 与 `Accept: application/json`）：
1. 浏览器 `xhr.upload.onprogress` 实时更新「1. 上传 ZIP」进度条与百分比；上传完成后进入服务器处理阶段。
2. `ImportArchiveService::store()` 解压 ZIP 时通过回调按条目 emit `{stage:'extract', done, total, percent}` 的 NDJSON 事件；界面显示「2. 解压压缩包」`done / total` 与百分比（无回调时行为不变）。
3. `HugoImportService::run()` dry_run 逐文件处理时 emit `{stage:'preflight', done, total, percent}` 事件；界面显示「3. 预检内容」进度。
4. 流式响应 `Content-Type: application/x-ndjson`，禁用代理缓冲（`X-Accel-Buffering: no`）：成功后 emit `{stage:'done', redirect}`，前端跳转 `admin.cms.imports.review`；失败 emit `{stage:'error', message}` 并恢复按钮；入口校验失败仍返回标准 422 JSON。服务器目录来源跳过上传与解压阶段，只显示预检进度。
5. 非流式普通表单提交保留同步预检后重定向行为（渐进增强）。失败时清理上传临时目录；成功后批次持有临时目录，确认导入成功后再清理，未确认按 TTL 过期清理。**预检不创建/修改文章、分类、标签、媒体**。

### 6.2 Step 2：`review` 与 `apply`

`GET review`：
- 仅允许 `mode=dry_run`、`status=completed` 的批次；其他状态返回详情或 403/404 语义的跳转提示。
- 若已存在 `source_batch_id = batch.id` 的 apply 批次，跳转提示「该预检已执行导入」。
- 校验 `batch.source_path/content` 仍存在；上传临时目录过期或路径缺失时，跳转 `create` 并提示重新选择来源。
- 展示步骤 2：来源摘要（文件名或路径、批次号、预检时间）、预检统计卡片（总数/新建/更新/跳过/冲突/失败，另显示分类/标签/媒体/警告）、逐文件报告（按动作筛选 + 每页 30 条，查询参数保持），以及右侧写入摘要和「确认导入 N 项」按钮。报告筛选仅允许 `all/created/updated/skipped/conflict/failed`（与报告 action 对齐；兼容 `failed`）。
- 点击「确认导入」打开现有 `<x-admin::confirm-dialog>`（原生 confirm 禁用），说明将写入的数量与不覆盖/冲突跳过规则；表单 POST 到 `apply`。

`POST apply`：
1. 校验 Gate 与批次条件（dry_run completed、无已执行 apply、来源仍存在）。
2. 获取导入锁，调用 `HugoImportService::run($sourcePath, true, $currentUser, $sourceType, $sourceName, $batch->id)`；`user_id` 即当前超级管理员作者。
3. 成功后记录 `AuditLogger::record('cms.import.batch', $applyBatch, details: ['stats' => $applyBatch->stats], userId: $user->id)`；清理上传临时目录；重定向到 `admin.cms.imports.show`，flash 成功摘要（创建/更新/跳过/冲突/失败数量）。
4. 失败：不删除路径来源；上传来源保留至 TTL；返回 review 或重定向提示错误，由批次记录保留 failed 结果。若并发或锁冲突返回明确错误，不开始第二次导入。

### 6.3 并发保护

在 `HugoImportService::run()` 外层使用 `Cache::lock('adminflow-cms:import-hugo', 1800)` 的非阻塞锁；获取失败抛出 `ImportInProgressException`（或等价领域异常，消息「已有导入任务正在执行，请稍后再试」）。CLI 与 UI 共享同一把锁；`finally` 释放。预检与导入都持锁，避免两个 dry-run 或 dry-run/apply 并发写批次和媒体。

## 7. 界面与交互

- 所有页面沿用 Nordic Minimal：`<x-admin::page-header>`、`<x-admin::table-card>`、`<x-admin::badge>`、`<x-admin::stat-card>`、`<x-admin::confirm-dialog>`，字号/按钮/间距遵守 `docs/admin-ui.md`。不新建前端框架或依赖。
- `create` 的来源切换和上传文件名显示用少量原生 JS 完成；提交时禁用按钮并显示「预检中…」，避免重复提交。客服端禁用不是安全边界，后端仍校验与加锁。
- `review` 展示采用方向 2 的两栏布局：主栏来源+预检报告，右侧摘要；窄屏单列。
- `index` 更新页头说明、新增主按钮「新建导入」；来源列显示 `sourceLabel()` 和来源类型提示；保留现有统计列与分页。
- 列表、详情、预检报告只使用控制器准备好的数据；模板不查询、不触发懒加载。

## 8. 测试与验收

新增/更新 Feature 测试覆盖：
- 权限：编辑者/访客访问 create/preflight/review/apply 均被拒绝；超级管理员可进入两步流程。
- 上传 ZIP：预检成功只生成 dry_run 批次与零业务写入；带单层顶层目录的 ZIP 可识别；缺少 content、路径穿越/绝对路径/符号链接、非法文件均被拒绝且清理临时目录；超限配置可验证。
- 路径来源：合法目录预检成功；不存在/无 content/相对路径被拒绝且不产生批次。
- 审核页：仅 dry-run completed 且来源存在可确认；已执行预检不可重复确认；过期/缺失来源请求返回 create 并提示；报告筛选与分页保留查询参数。
- 执行导入：确认后生成 apply 批次、内容入库、关联 source_batch_id、审计日志记录、上传临时目录清理；再次提交同一预检被拒绝；冲突/失败路径不破坏已有内容。
- 并发锁：持锁时第二次预检/导入返回明确错误并释放后可再次执行。
- 既有 `HugoImportCommandTest`、`HugoImportDryRunTest`、`HugoImportApplyTest` 等保持通过。
- 手工验证：上传真实 Hugo ZIP 与服务器目录各走一遍预检→确认，检查 422 错误、禁用态、确认弹窗、来源摘要和批次详情；`npm run build`；Mago 检查。

## 9. 主要改动文件

- 迁移：`packages/cms/database/migrations/2026_12_21_000002_add_source_metadata_to_cms_import_batches.php`
- CMS 配置：`packages/cms/config/adminflow-cms.php`
- 模型：`packages/cms/src/Models/ImportBatch.php`
- 服务：`HugoImportService.php`（锁与元数据参数）、新建 `ImportArchiveService.php`、新建 `ImportInProgressException.php`
- 控制器：`ImportController.php`（create/preflight/review/apply 与报告分页）、`CmsServiceProvider.php`（Gate `cms.import.run`）
- 路由：`packages/cms/routes/admin.php`
- 视图：`packages/cms/resources/views/imports/index.blade.php`、`show.blade.php`、新建 `create.blade.php`、`review.blade.php`（及必要 partials）
- 测试：新建 `tests/Feature/ImportUiTest.php`，必要时扩展 `ImportReportTest.php`、`HugoImport*Test.php`、`PostCoverTest.php` 不相关不改。
