# P1-10 本地验收与恢复手册

演练日期为 2026-12-13，代码基线为 `fd01f8c`。环境使用仓库已有的 Sail 镜像和依赖锁文件。实测 PHP 8.5.12、MySQL 8.4.13 和 Vite 6.4.6。本次未调整版本。

## 从空库启动

按 README 引导 Composer 依赖后，用全新 Compose 项目和独立卷启动。为第二个实例选择可用的应用、Vite 和 MySQL 端口，并在 `.env` 中匹配 `APP_URL`。以下命令在新实例的工作目录运行。

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan adminflow:admin-init
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
./vendor/bin/sail artisan test --compact
```

迁移后检查应用库的用户和文章均为 0，再运行管理员初始化。用该账户登录 `/admin`，打开文章编辑器，插入媒体库图片，再用访客窗口提交评论并在后台审核。测试套件应连接单独的 MySQL 测试库。

## 备份源实例

选择无部署、迁移和上传写入的窗口。数据库逻辑快照与上传文件归档分开执行，期间暂停写入可避免文件与数据库引用错位。以下命令在源实例目录运行。将 `BACKUP_DIR` 设为仓库外、只有操作者可访问的目录。

```bash
umask 077
mkdir -m 700 "$BACKUP_DIR"
docker compose exec -T mysql sh -ec '
  export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
  exec mysqldump --single-transaction --quick --no-tablespaces -uroot "$MYSQL_DATABASE"
' > "$BACKUP_DIR/database.sql"
docker compose exec -T laravel.test tar -C /var/www/html/storage -czf - app \
  > "$BACKUP_DIR/storage.tar.gz"
cp .env "$BACKUP_DIR/source.env"
chmod 600 "$BACKUP_DIR/source.env"
```

确认运行中的应用使用 `MYSQL_DATABASE` 指向的库。若调整过 Laravel 存储盘，请另外归档数据库记录实际引用的存储位置。保存对应的代码版本、依赖锁文件和数据库版本。配置备份包含密钥，放入受控备份位置。

## 恢复到隔离实例

1. 准备与源一致的代码和依赖，复制 `.env.example`，设置独立项目名与端口。使用回环地址绑定演练端口。用独立 Compose 项目启动一个空 MySQL 库，检查 `docker compose -p "$RESTORE_PROJECT" ps` 中的项目和卷名称。
2. 在恢复实例工作目录执行下列命令。`MYSQL_DATABASE` 是恢复容器中新建的空库。SQL 文件可能包含删表语句，先核对目标项目和库名。
3. 将源 `APP_KEY` 和应用所需配置从受控备份恢复到目标 `.env`。保留目标的数据库连接参数、隔离端口和 `APP_URL`。如果按磁盘配置区分上传位置，继续使用与媒体记录匹配的存储盘。重启应用容器以加载恢复配置。

```bash
docker compose -p "$RESTORE_PROJECT" exec -T mysql sh -ec '
  export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
  exec mysql -uroot "$MYSQL_DATABASE"
' < "$BACKUP_DIR/database.sql"
tar -xzf "$BACKUP_DIR/storage.tar.gz" -C storage
docker compose -p "$RESTORE_PROJECT" restart laravel.test
```

4. 对照源实例核对文章、媒体、评论及评论父级关系。请求恢复站点的原图和缩略图，比较响应字节的 SHA-256。重启数据库后复查内容和图片。演练完成后用 `docker compose -p "$RESTORE_PROJECT" stop` 停止隔离实例，保留卷供复查。

## 演练结果

| 检查 | 结果 |
| --- | --- |
| 空库初始化 | 18 项迁移成功。初始化前用户、文章各 0，`adminflow:admin-init` 成功创建管理员。 |
| 依赖与资源 | 复用现有 vendor 后，`composer install` 校验锁文件并完成包发现。容器内 `npm ci` 和 `npm run build` 成功。npm 提示 esbuild 安装脚本受限，Vite 提示 HTMX 包使用 `eval`。 |
| MySQL 测试 | 191 项通过，1,126 条断言。覆盖授权、并发编辑、发布隔离、媒体、评论及导入。 |
| Chrome 交互 | 验证未登录跳转、后台登录及会话 Cookie、HTMX 表单的 HTTP 422 错误反馈、媒体选择与 Markdown 插入。手机宽度下提交访客评论，验证审核前隐藏、后台通过后公开。 |
| 数据库与媒体恢复 | 192 篇内容、1,559 条评论（含 305 条回复）、2 张媒体。两张原图及两张缩略图的 HTTP 响应与源实例逐字节一致。重启数据库后数量及抽查图片仍可读取。 |

## Hugo 迁移核对

- 恢复库保留 130 条独立 Hugo 来源记录，含 129 篇已发布文章和 1 篇草稿。129 篇公开详情全部返回 HTTP 200。此前导入记录显示 11 个分类、60 个标签，重复执行跳过 130 篇。
- 以本地 Hugo 生成的 sitemap 加上旧归档页为样本。215 个地址中 186 个返回 200，29 个返回 404。样本中的 124 个文章详情全部可达。404 包含分类路径 11 个、标签路径 15 个，以及 `/posts/`、`/collections/`、`/archives/`。CMS 的归档路径为 `/archive`。
- 129 篇文章的渲染正文中，识别出 3 个旧日期式内链和 23 个同域图片目标，在恢复站点均返回 404。图片包括 1 个缺失源文件和 22 个指向旧域名 `/static/images/` 的引用。外部域名的 93 个链接目标和 82 个图片目标仅做盘点。
- 导入支持 YAML front matter。Markdown 渲染沿用 CMS 的原始 HTML 清理规则。旧站分类与标签归并后，部分旧路径失去直接对应项。演练记录这些差异，沿用 P1-09 的地址处理决定。

本次验收适用于本地 Sail。第三方图片的可用性、恢复库的浏览器登录和生产环境仍未验证。
