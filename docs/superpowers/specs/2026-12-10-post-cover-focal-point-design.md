# 文章封面与焦点裁剪设计（P1-08 增补）

- **日期**：2026-12-10
- **状态**：待用户复核
- **范围**：CMS 文章封面选择、焦点裁剪、两个前台主题的列表封面展示
- **选型**：方案 B + 焦点裁剪
- **列表比例**：16:10，两个主题都显示

## 1. 目标

1. 文章列表在两个前台主题中统一显示 16:10 封面。
2. 发布/编辑文章时可以从媒体库选择封面，并通过拖拽设置 16:10 展示焦点。
3. 同一张封面、同一个焦点同时服务 Profile Rail 与 Reading Room，不生成每个主题独立裁图。
4. 保持现有 `cover_image_url` 封面兼容，不要求存量文章迁移。

## 2. 非目标

- 不生成实际的裁切新文件。
- 不生成 480 / 960 / 1600 响应式派生图。
- 不做每个主题独立裁剪参数。
- 不建设拖拽式图片编辑器或自由缩放画布。
- 不改变媒体库现有上传、去重、删除规则。

## 3. 数据模型

### 3.1 新增迁移

新增迁移文件：

`packages/cms/database/migrations/2026_12_10_000004_add_cover_media_to_cms_posts.php`

在 `cms_posts` 增加：

| 字段 | 类型 | 规则 |
| --- | --- | --- |
| `cover_media_id` | UUID / char(36)，nullable | 外键 `cms_media.id`，`nullOnDelete` |
| `cover_focus_x` | unsignedTinyInteger，默认 50 | 0–100 |
| `cover_focus_y` | unsignedTinyInteger，默认 50 | 0–100 |
| `cover_alt` | string(255)，nullable | 封面替代文本 |

保留 `cover_image_url`，用于旧数据和外部图片地址。

### 3.2 Post 模型

`Post` 增加：

- `cover_media_id`、`cover_focus_x`、`cover_focus_y`、`cover_alt` 到 `$fillable`。
- `cover_focus_x`、`cover_focus_y` 转为整数。
- `coverMedia(): BelongsTo<MediaImage>`。
- `coverUrl(): ?string`
  - `coverMedia` 存在时返回 `$this->coverMedia->url()`；
  - 否则返回 `cover_image_url`；
  - 都为空返回 `null`。
- `coverThumbnailUrl(): ?string`
  - `coverMedia` 存在时返回 `$this->coverMedia->thumbnailUrl()`；
  - 否则返回 `cover_image_url`；
  - 都为空返回 `null`。
- `coverPosition(): string`
  - 返回 `"{$x}% {$y}%"`，用于 CSS `object-position`。
  - 值在读取时限制到 0–100，避免脏数据导致样式异常。
- `coverAlt(): string`
  - 优先 `cover_alt`；
  - 否则返回文章标题。

### 3.3 数据优先级

- 有 `cover_media_id`：媒体资源优先，旧 URL 不参与展示。
- 无 `cover_media_id` 但有 `cover_image_url`：继续显示旧 URL 封面。
- 两者都没有：列表显示 16:10 占位块；详情不显示封面。

媒体被删除时外键置空，文章自动回退到 `cover_image_url` 或占位状态。

## 4. 后台发布页

### 4.1 表单字段

在 `packages/cms/resources/views/posts/form.blade.php` 的文章元信息卡中增加“封面图”区域：

- 16:10 预览框。
- 当前封面预览。
- 按钮：
  - 选择封面；
  - 移除封面；
  - 重置焦点到中心。
- 可选输入：封面替代文本 `cover_alt`。
- 隐藏字段：
  - `cover_media_id`；
  - `cover_focus_x`；
  - `cover_focus_y`；
  - `remove_cover`（0/1）。
- 不新增封面 URL 输入框。
- 旧 `cover_image_url` 存在时作为当前封面显示在预览框中，可通过“移除封面”清除。
- 选择新媒体封面时，前端把 `remove_cover` 重置为 `0`；移除时设为 `1`。

没有封面时预览框显示空状态，不挤压表单布局。

### 4.2 媒体库选择模式

复用媒体选择器路由：

`GET /admin/cms/media/picker?mode=cover`

行为：

- 常规模式继续插入 Markdown 图片。
- `mode=cover` 时每个媒体项显示“设为封面”操作，不插入正文。
- 点击后：
  - 写入 `cover_media_id`；
  - 更新 16:10 预览；
  - 不覆盖用户已填写的 `cover_alt`；留空时前台回退文章标题；
  - 关闭媒体选择弹窗。
- 媒体选择仍要求 `cms.media.view` 权限。

### 4.3 焦点拖拽

- 预览容器固定 16:10。
- 图片使用 `object-fit: cover`。
- 在预览框内拖拽或点击，以容器百分比近似记录焦点：
  - 水平 0–100；
  - 垂直 0–100；
  - 默认中心 50 / 50；
  - 显示一个可拖拽焦点标记，重置按钮回到中心。
- 焦点只改变预览与前台 `object-position`，不改原图。
- 键盘可操作：焦点标记可聚焦，方向键每次微调 1%，Shift + 方向键每次 5%。

### 4.4 校验与持久化

`PostRequest` 增加：

- `cover_media_id`：nullable，UUID，存在于 `cms_media`。
- `cover_focus_x` / `cover_focus_y`：nullable，integer，0–100。
- `cover_alt`：nullable，string，max 255。
- `remove_cover`：nullable，boolean。
- 保留 `cover_image_url`：nullable，string，max 255，供旧数据与接口兼容。

`PostDataResolver`：

- 创建时：
  - 写入 `cover_media_id`、`cover_focus_x`、`cover_focus_y`、`cover_alt`；
  - 未提交焦点时使用 50 / 50；
  - 兼容旧 `cover_image_url`。
- 更新时：
  - `remove_cover = true`：清空 `cover_media_id` 与 `cover_image_url`，焦点重置为 50 / 50，清空 alt；
  - `cover_media_id` 有值：写入媒体 ID，并清空 `cover_image_url`，避免媒体删除后回退到旧封面；
  - `cover_media_id` 为空且 `remove_cover = false`：保留数据库中原有封面，不清空旧 URL；
  - 焦点与 alt 仅在提交时更新，否则保留原值。
- 媒体 ID 与旧 URL 同时存在时，展示层以媒体 ID 为优先。

权限沿用文章创建/编辑权限，不新增权限点。

## 5. 前台展示

### 5.1 共享封面组件

新增共享 Blade：

`packages/cms/resources/views/themes/shared/cover-thumb.blade.php`

输入：

- `$post`
- `$class` 可选附加类名

输出：

- 有封面：16:10 `<img>`，使用 `coverThumbnailUrl()` 与 `coverPosition()`。
- 无封面：16:10 占位块，显示站点名首字或简单几何占位，不使用随机假图。

### 5.2 列表规则

两个主题统一：

- 比例：16:10。
- 桌面展示尺寸：200 × 125。
- 移动端：占满可用宽度，保持 16:10。
- `object-fit: cover`。
- `object-position` 来自焦点字段。
- 图片使用媒体缩略图；旧 URL 直接使用 URL。

Profile Rail：

- 文章条目由“日期 + 文本”扩展为“日期 + 文本 + 右侧封面”。
- 无封面显示同尺寸占位块，保持行高稳定。

Reading Room：

- 文章流每条由“序号 + 文本”扩展为“序号 + 文本 + 右侧封面”。
- 无封面显示同尺寸占位块。

### 5.3 详情与 hero

- 文章详情封面统一 16:10，使用原图与焦点。
- 后台受保护预览 `packages/cms/resources/views/posts/preview.blade.php` 同步使用 `coverUrl()` 与 `coverPosition()`。
- Reading Room 首页 hero 保持 4:3，使用同一原图与焦点。
- 同一个焦点同时作用于列表、详情与 hero，不保存多套裁切参数。
- 封面替代文本优先使用 `cover_alt`，否则使用文章标题。

### 5.4 无封面回退

- 列表：显示 16:10 占位块。
- 详情：不显示封面区域。
- Reading Room hero：没有封面时继续使用现有装饰封面。
- 现有只有 `cover_image_url` 的文章无需修改即可继续显示。

## 6. 性能与安全

- 列表使用现有媒体缩略图（最长边 320px），避免为 200px 展示加载原图。
- 详情与 hero 使用原图，沿用现有媒体 URL 访问与缓存策略。
- 封面 URL 输出使用 Blade 转义。
- 焦点值在服务端和读取层均限制到 0–100。
- 媒体 ID 必须通过存在性校验。
- 不新增外部图片代理或远程抓取。

## 7. 测试

### 7.1 后端

- 迁移后字段存在，默认焦点为 50 / 50。
- 媒体封面关系正确，媒体删除后 `cover_media_id` 置空。
- `coverUrl()` / `coverThumbnailUrl()` 的媒体与旧 URL 优先级。
- `coverPosition()` 对越界焦点值进行限制。
- `PostRequest` 接受合法媒体、焦点、alt；拒绝不存在媒体和越界焦点。
- 创建与更新文章持久化封面字段。

### 7.2 后台

- 文章表单包含封面区域、`remove_cover` 与隐藏字段。
- `mode=cover` 媒体选择器只显示封面选择操作。
- 封面选择后预览与字段更新逻辑可被浏览器验证。
- 编辑已有媒体封面时回显预览和焦点。
- 编辑旧 URL 封面时可回显并移除。
- 移除封面后提交会清空媒体 ID 与旧 URL。
- 选择新媒体封面后旧 URL 被清空。

### 7.3 前台

- Profile Rail 列表有封面时显示 16:10 缩略图与正确 `object-position`。
- Reading Room 列表有封面时显示 16:10 缩略图。
- 两主题无封面时显示占位块。
- 文章详情与 Reading Room hero 使用媒体封面与焦点。
- 旧 `cover_image_url` 文章继续正常显示。
- 媒体封面优先于旧 URL。

### 7.4 回归

- 全量 PHPUnit。
- Mago lint / format。
- `./vendor/bin/sail npm run build`。
- 桌面与移动端、深浅模式截图检查。

## 8. 兼容与回滚

- 新增字段均可空，旧数据无需回填。
- 回滚迁移删除新增字段，不影响 `cover_image_url`。
- 旧模板行为保留，未设置新封面的文章展示逻辑不变。
- 媒体删除已由现有外键规则处理。

## 9. 实施顺序

1. 迁移、模型关系与访问器。
2. 请求校验与发布数据写入。
3. 媒体库 cover 模式、发布页封面 UI 与 `post-cover.js`。
4. 两个主题列表封面组件。
5. 详情与 hero 焦点展示。
6. 测试、构建与截图验证。

## 10. 后续候选

- 单张 16:10 派生图，提升列表清晰度。
- 480 / 960 / 1600 响应式派生图。
- 真正的可视裁切编辑器。
- 每个主题独立裁剪参数（只有当主题比例差异无法共用焦点时才考虑）。
