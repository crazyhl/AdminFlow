# Runtime Image Cross-Build Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 在本机将 AdminFlow 运行环境镜像构建为 `linux/amd64` 并推送到 Docker Hub，生产服务器可直接拉取启动。

**Architecture:** 新增 `deploy/runtime/build-and-push.sh`，封装 Docker Buildx 的目标平台、Dockerfile、上下文、标签和 push。更新 `deploy/README.md`，说明 Docker Hub 镜像变量、服务器拉取和 `--no-build` 启动流程。现有 Compose 的 `build` 配置继续保留。

**Tech Stack:** POSIX shell、Docker Buildx、Docker Compose、Markdown。

**Spec:** `docs/superpowers/specs/2026-12-22-runtime-image-cross-build-design.md`

## Global Constraints

- 目标平台固定为 `linux/amd64`。
- 不把 Docker Hub 用户名、访问令牌或仓库名写入项目。
- 复用 `ADMINFLOW_RUNTIME_IMAGE` 环境变量。
- 生产启动使用 `docker compose pull` 和 `docker compose up -d --no-build`。
- 不执行自动登录、push、commit 或服务器部署。

## Review Focus

- 缺少镜像名或标签时，脚本必须给出可读错误并退出。测试脚本参数校验。
- Docker Hub 镜像名含组织名和仓库名时，脚本必须原样传给 Buildx。测试命令参数组装。
- 自定义 Buildx builder 时，脚本必须使用 `BUILDER`。测试环境变量覆盖。
- 1Panel 与 standalone 必须使用同一个镜像变量。检查两份 Compose 和部署文档。
- 服务器执行 `up` 时不能隐式重新构建。检查文档命令包含 `--no-build`。

---

### Task 1: Add Buildx push script

**Files:**
- Create: `deploy/runtime/build-and-push.sh`
- Test: shell syntax and help/argument checks through direct commands

**Interfaces:**
- Consumes: positional argument 1 as Docker Hub image name, positional argument 2 as image tag.
- Produces: `docker buildx build --platform linux/amd64 --file deploy/runtime/Dockerfile --tag <image>:<tag> --push .` with optional `BUILDER` passed through `--builder`.

- [ ] **Step 1: Define script interface and validation**

  Require `<image>` and `<tag>` positional arguments. Print usage and exit non-zero when either is missing. Accept `BUILDER` only when set, and reject whitespace-containing image or tag values before invoking Docker.

- [ ] **Step 2: Implement the Buildx command**

  Resolve repository root from the script location so the command works from any current directory. Use `deploy/runtime` as Dockerfile context, pass `--platform linux/amd64`, tag the image as `<image>:<tag>`, and always pass `--push`.

- [ ] **Step 3: Verify script behavior**

  Run `sh -n deploy/runtime/build-and-push.sh` and verify it exits `0`.

  Run `deploy/runtime/build-and-push.sh` without arguments and verify it exits non-zero with usage text.

  Run `deploy/runtime/build-and-push.sh --help` and verify it exits `0` with usage text.

### Task 2: Document Docker Hub workflow

**Files:**
- Modify: `deploy/README.md`

**Interfaces:**
- Consumes: `deploy/runtime/build-and-push.sh` from Task 1.
- Produces: Copyable local build, Docker Hub push, server pull, and no-build startup instructions for both deployment modes.

- [ ] **Step 1: Add local build and push instructions**

  Add `docker login` and a command using `./deploy/runtime/build-and-push.sh <dockerhub-user>/<repository> <tag>`. State that the target platform is `linux/amd64` and that the credentials remain outside the repository.

- [ ] **Step 2: Add server image configuration**

  Show `ADMINFLOW_RUNTIME_IMAGE=<dockerhub-user>/<repository>:<tag>` for the deployment environment. Show `docker compose pull app` followed by `docker compose up -d --no-build` for both `1panel/docker-compose.yml` and `standalone/docker-compose.yml`.

- [ ] **Step 3: Verify documentation and Compose compatibility**

  Run `docker compose -f deploy/1panel/docker-compose.yml config` and `docker compose -f deploy/standalone/docker-compose.yml config` with a sample `ADMINFLOW_RUNTIME_IMAGE`, verifying both render successfully and retain the image variable.

  Search the edited documentation for `linux/amd64`, `ADMINFLOW_RUNTIME_IMAGE`, `docker compose pull app`, and `--no-build`.

### Task 3: Final verification

**Files:**
- Verify: `deploy/runtime/build-and-push.sh`, `deploy/README.md`, both deployment Compose files

- [ ] **Step 1: Inspect the final diff**

  Run `git diff --check` and inspect `git diff -- deploy/runtime/build-and-push.sh deploy/README.md docs/superpowers/specs/2026-12-22-runtime-image-cross-build-design.md docs/superpowers/plans/2026-12-22-runtime-image-cross-build.md`.

- [ ] **Step 2: Run project-required PHP checks when applicable**

  The changes contain no PHP code. Do not run Mago for this shell and documentation-only change.

- [ ] **Step 3: Report verification limits**

  Report shell and Compose verification results. Do not claim a successful Docker Hub push or remote `amd64` pull unless the user runs the command with valid credentials and a reachable registry.
