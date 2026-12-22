# AdminFlow 运行环境镜像跨架构构建设计

## 意图

允许在本机使用 Docker Buildx 构建 `linux/amd64` 运行环境镜像，推送到 Docker Hub，生产服务器直接拉取镜像启动，避免在服务器上执行耗时的 PHP 扩展构建。

## 目标

- 为 `deploy/runtime/Dockerfile` 提供可复用的 Buildx 构建并推送入口。
- 通过 `ADMINFLOW_RUNTIME_IMAGE` 复用现有 1Panel 和 standalone Compose 配置。
- 在部署文档中说明本机 push、服务器 pull、禁止重新 build 的完整流程。
- 保留 Compose 本地构建能力，避免改变现有开发和无镜像环境的安装流程。

## 非目标

- 不把 Docker Hub 用户名、访问令牌或仓库名写入项目。
- 不自动执行 Docker Hub 登录、镜像推送或服务器部署。
- 不改变应用发布包构建流程。
- 不把生产 Compose 强制绑定到 `linux/amd64`，避免影响 ARM 本机开发。

## 约束

- 目标平台固定为 `linux/amd64`。
- 镜像标签由调用者传入，默认值只用于本地示例。
- 生产启动必须显式使用 `docker compose pull` 和 `docker compose up -d --no-build`。
- 遵循现有 `ADMINFLOW_RUNTIME_IMAGE` 环境变量和两个部署模式。

## 方案

1. 新增 Buildx 脚本并更新部署文档。脚本封装平台、构建上下文、镜像标签和 `--push`，调用者只提供 Docker Hub 镜像名和标签。推荐此方案，因为它可复用、不会污染现有 Compose 行为，也不保存凭据。
2. 在 Compose 中加入 `platform: linux/amd64`。配置集中，但会让本机 Compose 默认使用目标架构，增加 ARM 本机开发成本。
3. 只在文档中提供一次性命令。改动最少，但容易出现标签、上下文和服务器启动参数不一致。

## 设计

- 新增 `deploy/runtime/build-and-push.sh`。
- 脚本支持 `IMAGE`、`TAG` 和可选的 `BUILDER` 环境变量，默认构建 `linux/amd64` 并直接 push。
- 文档新增 Docker Hub 构建与服务器拉取章节，分别覆盖 1Panel 和 standalone。
- 验证包含 Shell 语法、Buildx dry-run 配置检查、Compose 配置渲染和文件差异检查。真实 Docker Hub push 需要用户凭据，因此不在本地自动执行。
