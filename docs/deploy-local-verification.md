# 本机生产形态验证记录

验证日期：2026-12-22。环境：macOS arm64 Docker Engine `29.10.2`，本地 Linux 容器。目标为验证 **1Panel 拓扑** 与 **裸 Ubuntu Docker 拓扑** 的共同运行环境、发布包切换、更新便利性与关键生产行为；真实 1Panel 面板与真实 Ubuntu 主机联调仍需按 `deploy/README.md` 清单执行。

## 验证版本

- FrankenPHP `1.14.2` / PHP `8.5.14` / `dunglas/frankenphp:1.14.2-php8.5.14-trixie`
- Caddy `2.11.9-alpine`（standalone 反代）；Composer `2.11.4`、Node `26.8.2` 仅构建期使用
- MySQL `9.7.4`（standalone 临时测试；最新 `mysql:latest` 当前为 `26.10.0.1` innovation，正式生产版本待用户确认）
- 运行环境镜像内置扩展：`pdo_mysql`、`intl`、`zip`、`gd`、`bcmath`、`exif` 等；PHP 配置 `upload_max_filesize=210M`、`post_max_size=220M`、OPcache 关闭时间戳检查。

## 已验证项目

### 构建与发布包
- `deploy/bin/build-release` 成功构建无 dev 依赖、无 node_modules 的发布包；包含 `public/build/manifest.json` 与 `manifest.json`。
- 发布包使用相对软链 `app/storage -> ../../../shared/storage`；容器内应用以 `uid=33(www-data)` 运行。
- 首次部署因旧 `bootstrap/cache/packages.php` 带入 dev provider（Collision）失败，已修复构建排除与部署缓存清理后重建验证通过。

### 裸 Ubuntu Docker 拓扑（standalone）
- Compose 启动 `app`（FrankenPHP）+ `mysql` + `caddy`；`/up` 经 Caddy 返回 200。
- 空库执行全部迁移通过（含 2026-12-21 新增 SEO/导入来源字段）；`adminflow:admin-init` 创建管理员成功。
- 通过 Caddy 完成后台登录（CSRF + 数据库会话）、Dashboard 200、`/admin/cms/imports/create` 200、`/robots.txt` 200、首页 200、Vite 静态资源 200。
- 通过 `X-Forwarded-Proto/Host` 请求验证 `TRUSTED_PROXIES` 生效，生成 `https://blog.example.test/build/assets/...` 资源地址。
- 登录态下经 Caddy 上传小型 ZIP 调用界面预检，实时收到 NDJSON：`extract`（3 项进度）→ `preflight`（1 项 100%）→ `done`（跳转 review）；服务端 dry-run 批次创建且不写文章；临时目录落在 `shared/storage/app/private/cms/imports`。
- 构建第二个 release 并执行 `deploy local-r2 --mode standalone`，`current` 切换为 `releases/local-r2`，应用容器重建后 `/up`、首页、原登录会话及导入页均正常；验证更新便利性。
- 应用容器以 `www-data` 运行下重复上传 ZIP 预检成功，确认共享存储与临时目录权限正常。

### 1Panel 拓扑本地模拟
- 建立外部 Docker 网络 `adminflow-1panel-test`，独立 MySQL 容器作为外部数据库；`deploy local-r2 --mode 1panel` 启动应用，`docker compose ps` 确认应用无宿主机端口发布且 healthy。
- Compose 网络别名 `adminflow-gateway` 可被同网络代理容器访问；经代理访问 `/up`、首页、`/robots.txt`、登录页均返回 200。
- 空库迁移全部通过（验证外部 MySQL 连接）；切换到 `www-data` 运行时/重建应用后仍 healthy 且代理访问正常。
- 说明：真实的 1Panel 面板（OpenResty 站点/TLS/网络/备份任务）与裸 Ubuntu 主机安装尚未执行，需按 `deploy/README.md` 验收清单在目标主机复核。

## 已知边界与后续

- 同步导入大体积 ZIP 的耗时受代理/PHP 超时约束；部署模板已关闭反代缓冲并放宽 `max_execution_time`，正式环境仍需按实际数据规模验证。
- `routes/web.php` 含闭包 `robots.txt` 路由，部署脚本不执行 `route:cache`；后续可改为控制器再启用。
- 与项目版本策略的待确认项：Docker Hub `mysql:latest` 目前为 `26.10.0.1`，`mysql:lts` 为 `9.7.4`；本地验证使用 9.7.4 LTS。正式部署前由用户决定固定 MySQL 8.4 LTS / 9.7 LTS / 26.10 innovation 或其他目标版本，再更新 Compose 镜像标签/摘要。
- 真实 1Panel 与裸 Ubuntu 服务器联调、备份恢复演练及外网 HTTPS 验收待服务器信息提供后执行。
