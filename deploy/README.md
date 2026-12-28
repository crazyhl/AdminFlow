# AdminFlow 部署与更新手册

适用目标：**1Panel 反代 + 外部 MySQL** 与 **裸 Ubuntu + Docker Compose（应用 + MySQL + Caddy）**。两种模式共用同一个固定运行环境镜像、同一个应用发布包和同一个 `deploy` 切换脚本。

## 1. 版本核对（2026-12-22）

| 组件 | 固定版本 | 说明 |
| --- | --- | --- |
| FrankenPHP / PHP | `dunglas/frankenphp:1.14.2-php8.5.14-trixie` | PHP 8.5.14 为当日最新稳定版，镜像固定版本标签 |
| PHP 扩展 | `pdo_mysql`、`intl`、`zip`、`gd`、`bcmath`、`exif` | 另有自带 curl/mbstring/openssl/opcache 等 |
| Composer 构建镜像 | `composer:2.11.4` | 仅构建发布包时使用，生产不运行 |
| Node 构建镜像 | `node:26.8.2-trixie-slim` | 仅构建 Vite 资源时使用，生产镜像无 Node |
| Caddy（standalone 反代） | `caddy:2.11.9-alpine` | 仅独立 Ubuntu 栈使用；1Panel 用其 OpenResty |
| MySQL（standalone 本地验证） | `mysql:9.7.4` | LTS 固定测试版本。注意 Docker Hub `mysql:latest` 当前为 `26.10.0.1`（innovation）；正式采用前按项目版本策略由用户确认并固定目标版本/摘要 |
| Laravel / 整体版本 | Laravel 13.x、APP_VERSION `0.11.0` | 以仓库配置与发布标签为准 |

生产升级 PHP/FrankenPHP/系统依赖时才重建运行环境镜像；日常业务代码发布不重建镜像。

## 2. 服务器目录

```text
/opt/adminflow/
  deploy/                   # 本目录内容（1panel/ standalone/ runtime/ bin/ env/）
  releases/
    <release-id>/
      app/                  # 代码、vendor（无 dev）、public/build
      manifest.json
  current -> releases/<release-id>
  shared/
    backend.env             # 环境变量（chmod 600，不提交）
    storage/                # 持久化 storage（媒体、导入临时目录、日志、views）
    caddy/                  # standalone Caddy 证书与状态
    mysql/                  # standalone MySQL 数据目录
  backups/                  # 数据库/上传备份暂存，另存异机副本
```

- 容器挂载整个 `/opt/adminflow` 到相同绝对路径；切换 `current` 符号链接后重启/重建应用容器即可切换代码。
- 每个 release 的 `app/storage` 使用相对软链 `../../../shared/storage`，宿主与容器路径一致。
- 应用容器以 `www-data`（uid/gid 33）运行；`deploy` 脚本通过一次性 root 容器整理必要挂载目录属主，不整目录 chmod 777。
- Laravel 缓存文件写入 release 的 `bootstrap/cache`（`package:discover`、`config:cache`）与 `shared/storage/framework/views`；不启用 `route:cache`（`routes/web.php` 含闭包路由）。

## 3. 首次安装

### 公共准备

```bash
mkdir -p /opt/adminflow
cp -R deploy /opt/adminflow/deploy
cp /opt/adminflow/deploy/env/backend.env.example /opt/adminflow/shared/backend.env 2>/dev/null || {
  mkdir -p /opt/adminflow/shared
  cp /opt/adminflow/deploy/env/backend.env.example /opt/adminflow/shared/backend.env
}
chmod 600 /opt/adminflow/shared/backend.env
# 编辑 backend.env：APP_KEY、APP_URL、数据库账号密码、APP_SITE_ADDRESS 等
```

生成稳定 `APP_KEY`（仅首次）：`php artisan key:generate --show` 或在任意 PHP 8.5 容器执行 `openssl rand -base64 32` 后写成 `base64:...`。

构建固定运行环境镜像（首次或 PHP/扩展版本变更时）：

```bash
# 1Panel
docker compose -f /opt/adminflow/deploy/1panel/docker-compose.yml build app
# 裸 Ubuntu
docker compose -f /opt/adminflow/deploy/standalone/docker-compose.yml build app
```

### 本机交叉构建并推送运行环境镜像

生产服务器为 `linux/amd64` 时，可在本机用 Docker Buildx 构建并推送运行环境镜像。脚本不会保存 Docker Hub 用户名、令牌或仓库名。

```bash
docker login
./deploy/runtime/build-and-push.sh <dockerhub-user>/<repository> <tag>
```

脚本固定使用 `linux/amd64`、`deploy/runtime/Dockerfile` 和 `deploy/runtime` 构建上下文，并直接执行 `docker buildx build --push`。需要指定已有 Buildx builder 时，设置 `BUILDER`：

```bash
BUILDER=<builder-name> ./deploy/runtime/build-and-push.sh <dockerhub-user>/<repository> <tag>
```

服务器不要重新构建镜像。先把 `ADMINFLOW_RUNTIME_IMAGE` 设置为刚推送的完整镜像地址，再拉取并以 `--no-build` 启动。

```bash
export ADMINFLOW_RUNTIME_IMAGE=<dockerhub-user>/<repository>:<tag>

# 1Panel
docker compose -f /opt/adminflow/deploy/1panel/docker-compose.yml pull app
docker compose -f /opt/adminflow/deploy/1panel/docker-compose.yml up -d --no-build

# 裸 Ubuntu
docker compose -f /opt/adminflow/deploy/standalone/docker-compose.yml pull app
docker compose -f /opt/adminflow/deploy/standalone/docker-compose.yml up -d --no-build
```

### 本机构建业务 release

运行环境镜像和业务 release 分开发布。运行环境镜像包含 FrankenPHP、PHP 扩展和系统依赖；业务 release 包含应用代码、生产 Composer 依赖、前端构建产物和 `manifest.json`。

在项目源码根目录执行。构建过程使用固定的 Composer 和 Node Docker 镜像，不要求本机安装 PHP、Composer 或 Node：

```bash
export ADMINFLOW_RUNTIME_IMAGE=<dockerhub-user>/<repository>:<runtime-tag>

./deploy/bin/build-release \
  --source . \
  --root ./data/release-out \
  --id 20261222-002
```

生成目录结构：

```text
data/release-out/releases/20261222-002/
├── app/
│   ├── artisan
│   ├── vendor/
│   └── public/build/manifest.json
└── manifest.json
```

将整个 release 目录上传到服务器。不要只上传 `app/`：

```bash
rsync -az \
  ./data/release-out/releases/20261222-002/ \
  user@server:/opt/adminflow/releases/20261222-002/
```

服务器部署。不要加 `--build`，否则会在服务器重新构建运行环境镜像：

```bash
sudo env \
  ADMINFLOW_RUNTIME_IMAGE=<dockerhub-user>/<repository>:<runtime-tag> \
  /opt/adminflow/deploy/bin/deploy \
  20261222-002 \
  --mode 1panel \
  --root /opt/adminflow
```

裸 Ubuntu 将 `--mode 1panel` 改为 `--mode standalone`。

首次发布并迁移（短暂维护窗口）：

```bash
# 模式一：1Panel（需先在 1Panel 建库和账号，并让应用加入 MySQL 所在网络）
/opt/adminflow/deploy/bin/deploy 20261222-001 --mode 1panel --root /opt/adminflow
docker compose -f /opt/adminflow/deploy/1panel/docker-compose.yml exec app php artisan migrate --force
docker compose -f /opt/adminflow/deploy/1panel/docker-compose.yml exec app php artisan adminflow:admin-init

# 模式二：裸 Ubuntu（应用 + MySQL + Caddy）
/opt/adminflow/deploy/bin/deploy 20261222-001 --mode standalone --root /opt/adminflow
docker compose -f /opt/adminflow/deploy/standalone/docker-compose.yml exec app php artisan migrate --force
docker compose -f /opt/adminflow/deploy/standalone/docker-compose.yml exec app php artisan adminflow:admin-init
```

### 1Panel 配置要点

1. 复制 `deploy/1panel/.env.example` 为 `deploy/1panel/.env`，按需设置 `ADMINFLOW_APP_PORT`。1Panel OpenResty 使用 `host` 网络时，应用仅将 8080 绑定到宿主机回环地址，避免直接暴露公网。
2. `shared/backend.env` 的 `DB_HOST` 填 MySQL 容器名/可达别名，数据库为 1Panel 独立新建的 AdminFlow 库。
3. 1Panel 创建反向代理站点，上游填 `http://127.0.0.1:18080`。OpenResty/代理需设置：
   - `client_max_body_size 220m;`（上传 200 MB ZIP）
   - `proxy_buffering off;` 与 `proxy_read_timeout 900s;`（NDJSON 预检进度与同步导入）
   - `proxy_set_header Host $host;`、`X-Real-IP $remote_addr`、`X-Forwarded-For $proxy_add_x_forwarded_for`、`X-Forwarded-Proto $scheme`、`X-Forwarded-Host $host`、`X-Forwarded-Port $server_port`
4. TLS 由 1Panel 终止，应用端口仅绑定宿主机回环地址；确认 `APP_URL=https://域名`、`SESSION_SECURE_COOKIE=true`、`TRUSTED_PROXIES=*`（应用不直接暴露，仅内网代理可达）。
5. 在 1Panel 设置 MySQL/持久目录备份任务，另将 `shared/storage` 与 `shared/backend.env` 纳入受控备份；1Panel 网站备份不等同于数据库+挂载目录都已备份。

#### 1Panel 静态缓存与伪静态

先备份 OpenResty 主配置、站点配置和反代文件。以下示例使用宿主机网络和默认应用端口，端口有调整时请同步修改所有 `proxy_pass`。

1. 在 OpenResty 主配置的 `http {}` 内加入 [openresty-http.conf](1panel/openresty-http.conf) 的内容，只加载一次。缓存目录位于 OpenResty 容器内，需可写，默认上限 512 MB，容器重建后可重新生成。
2. 在站点 `server {}` 内、`include /www/sites/域名/proxy/*.conf;` **之前**加入 [openresty-site.conf](1panel/openresty-site.conf) 的内容。保留原有 TLS、HSTS、Alt-Svc、证书验证和上传设置。已有同路径静态规则时先合并。若面板生成的是 `location ^~ /`，将其改为 `location /`，否则会跳过同级的静态缓存和敏感文件保护正则。保留证书验证的 `^~ /.well-known/acme-challenge`。删除根代理中原有的 `add_header X-Cache $upstream_cache_status;`，避免和 CDN 同名。面板重新生成代理配置后需复查。两个文件均为配置片段，不要让面板把它们自动加载到错误层级。
3. 1Panel 的「伪静态」留空。已有 `location /` 时保留并对照 [openresty-proxy.conf](1panel/openresty-proxy.conf) 检查，缺失时才加入该片段。反代保持原始路径和参数，由 [FrankenPHP](runtime/Caddyfile) 的 `try_files {path} index.php` 处理文章、分页及 Laravel 路由。不要在 OpenResty 站点根目录查找应用文件或重写到本地 PHP。
4. 用面板检查配置并重载。先验证下表，再启用 CDN。回退时先移除站点新增片段，再移除不再被引用的全局配置，检查后重载。

| 路径 | OpenResty | 浏览器及遵循源站响应头的 CDN |
| --- | --- | --- |
| `/build/assets/` 下带哈希的 JS、CSS、图片 | 1 小时 | 365 天，发布后使用新文件名 |
| `/images/` 下的静态图片 | 1 小时 | 1 小时，同名替换时建议改名 |
| `/media/` 原图和缩略图 | 不缓存 | 保留应用的 `max-age=0, must-revalidate`，避免删除后继续展示 |
| HTML、后台、登录、HTMX、导入等 | 不缓存 | CDN 设置为绕过缓存 |

静态规则仅用于公开目录，会移除转发给上游的 Cookie 和 Authorization。仅缓存符合类型、无 Set-Cookie 和 Cache-Control 的 200 响应。不要在 CDN 按全站文件扩展名强制缓存，也不要覆盖应用的 private 或 no-store。CDN 回源使用 HTTPS，回源 Host 和 SNI 匹配站点证书，源站地址避免指向已加速的同一域名。

#### 分层验证

从浏览器网络面板复制当前页面实际加载的 CSS、JS 或图片地址，连续两次 GET 同一个 URL。以下示例的域名和文件名需替换，第二组命令在运行 OpenResty 的宿主机执行。

```bash
host=blog.example.com
url="https://$host/build/assets/frontend-XXXXXXXX.css"
for i in 1 2; do
    curl -sS -D - -o /dev/null "$url" | grep -Ei '^(HTTP/|Via:|X-Cache:|Age:|X-Swift-CacheTime:|Cache-Control:|X-AdminFlow-Cache:)'
done
for i in 1 2; do
    curl --noproxy '*' --resolve "$host:443:127.0.0.1" -sS -D - -o /dev/null "$url" | grep -Ei '^(HTTP/|Cache-Control:|X-AdminFlow-Cache:)'
done
```

- 公网看[阿里云 CDN 命中标识](https://help.aliyun.com/zh/cdn/user-guide/does-the-ip-belong-to-cdn-pops)。`X-Cache: HIT` 表示命中，`MISS` 表示该次未命中。没有标识时，核对请求域名、DNS CNAME、节点 IP 和 CDN 控制台访问日志。单看 Cache-Control 无法判断命中。
- 源站直连看 `X-AdminFlow-Cache`。冷缓存通常先 MISS 后 HIT，已预热时可连续 HIT。CDN 可能复用首次回源时的响应头，公网看到的该值不能代表本次回源。再检查文章、分页、后台和媒体图片没有此头，上传与导入进度正常。

### 裸 Ubuntu Docker 配置要点

```bash
apt-get update && apt-get install -y docker.io docker-compose-v2  # 或 Docker 官方安装方式
# 确认 docker 服务启用；复制 deploy，准备 backend.env，设置 APP_SITE_ADDRESS=域名
cp /opt/adminflow/deploy/standalone/.env.example /opt/adminflow/deploy/standalone/.env
# 编辑 standalone/.env：ADMINFLOW_HTTP_PORT/HTTPS_PORT、镜像标签等
docker compose -f /opt/adminflow/deploy/standalone/docker-compose.yml up -d
```

- 生产域名填写 `shared/backend.env` 的 `APP_SITE_ADDRESS=blog.example.com`，Caddy 自动申请 HTTPS 证书；证书持久化在 `shared/caddy`。本机无域名测试可设 `APP_SITE_ADDRESS=http://localhost`。
- Caddy `reverse_proxy` 已设置 `flush_interval -1` 保持预检 NDJSON 实时透传；PHP 上传上限已由运行镜像配置为 210M/220M。
- 防火墙只放行 80/443（以及运维所需 SSH），不要暴露 3306；MySQL 只在 Compose 内部网络。
- 备份：定期 `docker compose exec -T mysql mysqldump ...`（或进入容器导出）+ 打包 `shared/storage`，保存 `shared/backend.env` 到安全位置；恢复演练在隔离目录/实例执行。

## 4. 日常更新与回退

```bash
# 1) 在源码 checkout 或 CI 构建机生成新 release（不重建运行环境镜像）
ADMINFLOW_RUNTIME_IMAGE=<dockerhub-user>/<repository>:<runtime-tag> \
  ./deploy/bin/build-release \
  --source /path/to/source \
  --root /path/to/data/release-out \
  --id <new-id>
# 上传 /path/to/data/release-out/releases/<new-id>/ 到服务器的 /opt/adminflow/releases/<new-id>/

# 2) 切换并重启应用；脚本会刷新 package/config/view 缓存、检查 /up 健康
/opt/adminflow/deploy/bin/deploy <new-id> --mode 1panel --root /opt/adminflow
/opt/adminflow/deploy/bin/deploy <new-id> --mode standalone --root /opt/adminflow

# 3) 涉及数据库结构变更时（先备份，窗口内执行）
docker compose -f /opt/adminflow/deploy/<mode>/docker-compose.yml exec app php artisan migrate --force

# 4) 回退（不自动回滚数据库）
/opt/adminflow/deploy/bin/deploy <previous-id> --mode <mode> --root /opt/adminflow
```

- 仅当 PHP、扩展或系统依赖变化时重建运行环境镜像并更新镜像标签：`deploy <id> --mode <mode> --build`。
- 旧 release 保留最近 3 个成功版本；不要删除 `current`、上一版及 `shared`。
- 更新前先在测试实例验证；正式数据不在压测/演练中破坏性使用。

## 5. 本地验证与正式服务器验收

本机验证记录见 [`docs/deploy-local-verification.md`](../docs/deploy-local-verification.md)。真实服务器验收时请按以下清单补齐：

### 1Panel 实测清单
- [ ] 用与 1Panel 共存的外部网络与 MySQL 实例启动 app，`docker compose ps` 确认 app 仅发布宿主机回环端口且 healthy。
- [ ] OpenResty 代理 `http://127.0.0.1:18080`，HTTPS 登录、后台页面、CSRF 写请求、Cookie Secure 正确。
- [ ] `/up`、`/robots.txt`、`/sitemap.xml`、前台文章/图片、媒体上传、评论、Hugo ZIP 上传与 NDJSON 预检进度、确认导入正常。
- [ ] `client_max_body_size` 与 PHP 210M/220M 一致；同步导入不被代理超时/缓冲截断。
- [ ] 更新一个新 release 后健康通过，回退旧 release 健康通过，数据库备份可恢复。

### 裸 Ubuntu Docker 实测清单
- [ ] 全新 Ubuntu 安装 Docker/Compose，按首次安装步骤启动应用 + MySQL + Caddy。
- [ ] 域名 HTTPS 自动签发，HTTP→HTTPS、`APP_URL`、Secure Cookie、CSRF、图片/媒体、评论、Hugo 界面导入正常。
- [ ] `shared/mysql`、`shared/storage`、`shared/caddy` 在容器重建后保留；`deploy` 更新与回退正常。
- [ ] 备份恢复演练：备份库 + `shared/storage` 恢复到隔离实例，文章/媒体/评论可读。
