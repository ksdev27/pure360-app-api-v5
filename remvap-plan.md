# PURE 360 API Laravel 重写计划

## 概述

在仓库根目录新建 Laravel 项目（`Revamp/`），以 **Strangler 模式**承载全新 **v5 RESTful API**（Sanctum 认证），同时保留 **v3 路由兼容层**（旧 X-Token / X-Authorization 认证）。未迁移的 v3 请求 proxy 至现有 CodeIgniter 应用。

**已确认决策：**

- **v3 过渡期策略**：Strangler — Laravel 先 proxy 未迁移的 v3 到旧 CI，已迁移的走新实现
- **Revamp 位置**：仓库根目录 `Revamp/`（与 `src/` 并列）
- **旧项目 v4/v5**：忽略，不迁移
- **新 API 版本**：v5（Sanctum）；v3 保留兼容

---

## 现状摘要

| 项目 | 现状 |
|------|------|
| 框架 | CodeIgniter 3 + PHP 7.1（[`src/`](src/)） |
| v3 路由 | ~297 条活跃路由（[`src/application/config/routes.php`](src/application/config/routes.php) + [`routes/api/v3/`](src/application/config/routes/api/v3/)） |
| v4/v5（旧） | 忽略，不迁移 |
| 认证（v3） | [`MY_Controller`](src/application/core/MY_Controller.php)：X-Token + X-Date → X-Authorization / X-Jwt-Token |
| 数据层 | 6 个 MySQL 连接组（按 region HK/SG/TW/CN 切换）+ Redis |
| 外部集成 | MBO、Stripe、JPush、WeChat、Zoom、阿里云等 ~15 个 Bridge |
| API 文档 | OpenAPI 3.0，317 operations（[`docs/openapi.yaml`](docs/openapi.yaml)） |
| Revamp | 新建于 [`Revamp/`](Revamp/) |

---

## 目标架构

```mermaid
flowchart TB
    Client[Mobile/Web Clients]
    Nginx[Nginx Reverse Proxy]
    Laravel[Revamp Laravel]
    LegacyCI[Legacy CI3 src/]
    DB[(MySQL multi-region)]
    Redis[(Redis)]

    Client --> Nginx
    Nginx -->|"/api/v5/*"| Laravel
    Nginx -->|"/api/v3/*"| Laravel
    Laravel -->|LegacyV3Auth middleware| V3Compat[v3 Compatibility Layer]
    V3Compat -->|migrated| V5Services[Shared Domain Services]
    V3Compat -->|not migrated| LegacyProxy[HTTP Proxy to CI]
    Laravel -->|Sanctum| V5Routes[v5 REST Controllers]
    V5Routes --> V5Services
    V3Compat --> DB
    V5Routes --> DB
    LegacyProxy --> LegacyCI
    LegacyCI --> DB
    Laravel --> Redis
```

**核心原则**

- **v5**：全新 RESTful 设计，Laravel Sanctum（Bearer token），放在 `Revamp/routes/v5/`
- **v3**：URL 与 response shape 不变；`LegacyV3Auth` middleware 复刻 [`MY_Controller`](src/application/core/MY_Controller.php) 逻辑；已迁移 endpoint 走 Laravel，未迁移的 proxy 到 CI
- **共享业务层**：v3 兼容层与 v5 控制器共用 Service/Repository，避免双份逻辑

---

## Phase 0：项目脚手架（1-2 周）

### 0.1 初始化 Laravel 项目

```bash
# 在仓库根目录
composer create-project laravel/laravel Revamp
```

- PHP **8.3+**（与 CI 7.1 并存，独立 Docker 镜像）
- Laravel **最新稳定版**（Laravel 12+）
- 安装核心包：
  - `laravel/sanctum` — v5 认证
  - `predis/predis` — Redis
  - `guzzlehttp/guzzle` — Legacy proxy + 外部 API
  - `spatie/laravel-data` 或 API Resources — 统一 response DTO（可选）

### 0.2 Revamp 目录结构

```
Revamp/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── V3/          # v3 兼容 Controller（薄层）
│   │   │   └── V5/          # v5 REST Controller
│   │   ├── Middleware/
│   │   │   ├── LegacyV3Auth.php      # 复刻 X-Token/X-Authorization
│   │   │   ├── LegacyAdminAuth.php   # @isAdmin 分支
│   │   │   ├── SetRegion.php         # region_id/region_code
│   │   │   └── ProxyToLegacy.php     # 未迁移路由 fallback
│   │   └── Resources/       # JSON 响应格式化
│   ├── Services/            # 业务逻辑（v3/v5 共用）
│   ├── Repositories/        # 数据访问
│   ├── Integrations/        # 外部 Bridge（从 CI libraries 迁移）
│   └── Support/
│       ├── LegacyAuth/      # 签名算法、session 校验
│       └── ApiResponse.php  # { error: {code, message}, data } 格式
├── routes/
│   ├── api.php
│   ├── v3/                  # 从 routes.php 自动生成/手工维护
│   └── v5/
├── config/
│   ├── database.php         # 6 连接组 + region 切换
│   ├── legacy.php           # app_id/secret、proxy URL、迁移状态表
│   └── sanctum.php
├── database/migrations/     # 仅新表（Sanctum tokens 等）
└── docker/                  # PHP 8.3-fpm 独立容器
```

### 0.3 Docker / Nginx 改造

更新 [`src/containers_config/nginx.conf`](src/containers_config/nginx.conf) 或在根目录新建 `docker-compose.revamp.yml`：

```nginx
# /api/v3/* 和 /api/v5/* → Laravel (Revamp/public)
location ~ ^/api/v[35]/ {
    try_files $uri $uri/ /index.php?$query_string;
    root /var/www/revamp/public;
    fastcgi_pass revamp-fpm:9000;
}
# 其余 → 旧 CI (src/index.php)
location / {
    try_files $uri $uri/ /index.php?$query_string;
    root /var/www/html;
    fastcgi_pass php-fpm:9000;
}
```

- 新增 `revamp-fpm` 服务（PHP 8.3）
- 旧 `php-fpm`（7.1）继续服务 CI，供 proxy fallback 和 cronjob 使用

---

## Phase 1：基础设施层（2-3 周）

### 1.1 多 Region 数据库

从 [`src/application/config/database.php`](src/application/config/database.php) 和 [`constants.php`](src/application/config/constants.php) 提取连接配置到 Laravel `config/database.php`：

| 连接名 | 数据库 | 用途 |
|--------|--------|------|
| `general` / `general_ro` | pure1_general | 通用 |
| `pure360` / `pure360_ro` | pure1_360 | 核心业务 |
| `clients` / `clients_ro` | pure_clients | 客户数据 |

实现 `RegionContext` service：根据 request 的 `region_id`/`region_code` 动态切换 default connection（对应 CI 的 `config->set_item('region_id', ...)`）。

### 1.2 统一 API Response

复刻 CI response 格式，确保 v3 客户端无感：

```php
// app/Support/ApiResponse.php
return response()->json([
    'error' => ['code' => 200, 'message' => 'Success'],
    'data'  => $payload,
]);
```

v5 可在此基础上增加 `meta`、HATEOAS links，或通过 `Accept-Version` header 区分。

### 1.3 Legacy Auth Middleware

从 [`MY_Controller`](src/application/core/MY_Controller.php) 提取并单元测试：

| 检查项 | 实现 |
|--------|------|
| X-Token | `md5(app_id + app_secret + X-Date)`，支持 [`api.php`](src/application/config/api.php) 多 credential |
| X-Date 过期 | `app_api_token_timeout_second` 配置 |
| X-Authorization | `md5(method + full_url + X-Date + session_id)` |
| X-Jwt-Token | HS256 JWT（迁移 [`PureJWT.php`](src/application/libraries/PureJWT.php)） |
| @validate 注解 | 改为 Route attribute 或 `config/legacy_routes.php` 元数据表 |
| @isAdmin | 独立 `LegacyAdminAuth` middleware |
| TW region 拒绝 | App 模式 region_id=3 返回 401 |
| 限流 | Redis throttle（`app_api_throttle`） |

认证元数据从 OpenAPI + CI docblock 批量生成 `config/legacy_routes.php`（可写脚本解析 [`scripts/generate_openapi.py`](scripts/generate_openapi.py) 已有 AST 逻辑）。

### 1.4 Legacy Proxy Fallback

`ProxyToLegacy` middleware / fallback route：

```php
// 未在 config/legacy.php migrated_routes 列表中的 v3 路由
Http::withHeaders($forwardedHeaders)
    ->send($request->method(), config('legacy.ci_base_url') . $request->getRequestUri(), ...);
```

- 转发 X-Token、X-Date、X-Authorization 等 headers
- 记录 proxy 日志，用于追踪迁移进度
- `migrated_routes` 配置驱动，每完成一个 domain 即切换

---

## Phase 2：v5 API 设计与 Sanctum 认证（2 周）

### 2.1 Sanctum 认证流

```mermaid
sequenceDiagram
    participant App
    participant V5 as Laravel v5
    participant DB

    App->>V5: POST /api/v5/auth/login
    V5->>DB: 验证用户（复用 User 逻辑）
    V5-->>App: { token: sanctum_plain_text_token }
    App->>V5: GET /api/v5/bookings (Authorization: Bearer ...)
    V5->>V5: auth:sanctum middleware
    V5-->>App: RESTful JSON
```

- `POST /api/v5/auth/login` — 用户名密码 / OTP / WeChat（复用 [`User.php`](src/application/controllers/User.php) 逻辑）
- `POST /api/v5/auth/logout` — 撤销 token
- `GET /api/v5/auth/me` — 当前用户
- Admin token：可用 Sanctum ability / separate guard

### 2.2 v5 RESTful 路由规范

与 v3 snake_case action URL 不同，v5 采用资源导向：

| v3（旧） | v5（新） |
|----------|----------|
| `POST /api/v3/booking` | `POST /api/v5/bookings` |
| `POST /api/v3/cancel_booking` | `DELETE /api/v5/bookings/{id}` |
| `GET /api/v3/get_booking_history` | `GET /api/v5/bookings?filter=history` |

路由文件按 domain 拆分（对齐 [`docs/paths/`](docs/paths/)）：

```
routes/v5/auth.php
routes/v5/bookings.php
routes/v5/catalog.php
routes/v5/profile.php
routes/v5/admin/...
```

### 2.3 OpenAPI v5 文档

在 [`docs/`](docs/) 新增 `paths/v5/` 目录，与 v3 文档并存；可用 `knuckleswtf/scribe` 或 `dedoc/scramble` 从 Laravel 自动生成。

---

## Phase 3：业务域迁移（核心，12-20 周，分 sprint）

按依赖关系和客户端影响优先级排序（参考 [`docs/README.md`](docs/README.md) operations 数量）：

| Sprint | Domain | v3 ops | 说明 |
|--------|--------|--------|------|
| 1 | auth-init | 9 | login/logout/init_setting — 阻塞其他域 |
| 2 | profile | 12 | 用户资料 |
| 3 | catalog + view | 27 | 排课、教练、地点 |
| 4 | booking | 7 | 核心业务 |
| 5 | notification | 14 | 推送相关 |
| 6 | admin | 81 | 最大域，可再分子 sprint |
| 7 | client-lifecycle | 13 | suspend/terminate/verify |
| 8 | integrations | 20 | MBO/Zoom/WeChat/InBody |
| 9 | 其余 | ~130 | campaign, mscrm, locker, misc, testing |

**每个 domain 迁移步骤（重复模板）**

1. 从 CI Model 提取 Eloquent Model / Repository（~100 个业务 model 在 [`src/application/models/`](src/application/models/)）
2. 实现 `Service` 层（业务逻辑从 Controller 下沉）
3. 实现 v5 Controller + FormRequest 验证
4. 实现 v3 薄 Controller（调用同一 Service，保持旧 URL + 旧参数名）
5. 将 v3 路由加入 `migrated_routes`，关闭 proxy
6. 对比测试：旧 CI vs Laravel response diff
7. 更新 OpenAPI

### 外部集成迁移

将 [`src/application/libraries/*_Bridge.php`](src/application/libraries/) 迁移为 `app/Integrations/`：

- `MboApiV6`, `PaymentApi_Bridge`, `Etl_Bridge`, `Attendize_Bridge`, `Inbody_Bridge`, `ZoomUtil`, `Pure360AdminPanelApi_Bridge` 等
- 封装为 Laravel Service Provider，支持 mock 测试

---

## Phase 4：Cronjob / CLI 迁移（并行，4-6 周）

CI cronjob 在 [`src/application/controllers/command/`](src/application/controllers/command/) 和 [`src/cronjob/`](src/cronjob/)：

- 迁移为 Laravel `app/Console/Commands/`
- 使用 `php artisan schedule:run` 替代现有 crontab
- 初期可保留 CI cron 运行，逐步切换

---

## Phase 5：测试与质量保障

| 类型 | 方案 |
|------|------|
| 单元测试 | Legacy auth 签名、Region 切换、Service 逻辑 |
| 契约测试 | 从 [`docs/openapi.yaml`](docs/openapi.yaml) 生成 v3 回归用例 |
| 对比测试 | CI vs Laravel 同请求 response diff（HTTP 测试套件） |
| 负载测试 | 复用 [`src/tests/loadtest/`](src/tests/loadtest/) 脚本，指向 Laravel |
| CI/CD | GitHub Actions: `Revamp/` 独立 pipeline（phpunit, pint, phpstan） |

---

## Phase 6：上线与收尾

1. **灰度**：Nginx 按 region 或 `%` 流量切换 v3 到 Laravel
2. **监控**：NewRelic / 日志对比 proxy vs native 错误率
3. **完成标准**：`migrated_routes` 覆盖全部 297 条 v3 路由，proxy 关闭
4. **退役**：旧 CI `src/` 仅保留 cronjob 直至全部迁移，最终下线
5. **移除**旧 [`routes/api/v5.php`](src/application/config/routes/api/v5.php)（已无用的 CI v5）

---

## 风险与缓解

| 风险 | 缓解 |
|------|------|
| 297 端点工作量巨大 | Strangler proxy 保证随时可上线；按 domain 增量交付 |
| v3 response 不兼容 | 契约测试 + 强制复用 `ApiResponse` 格式 |
| 多 DB region 切换 bug | `RegionContext` 中间件 + integration test per region |
| 外部集成回归 | Bridge 层先原样移植，再重构 |
| PHP 7.1 → 8.3 语法差异 | CI 与 Laravel 独立运行，无共享 PHP 代码 |

---

## 预估时间线

| 阶段 | 工期 | 产出 |
|------|------|------|
| Phase 0-1 | 3-5 周 | Laravel 脚手架 + DB + Legacy Auth + Proxy 可跑通 |
| Phase 2 | 2 周 | v5 Sanctum auth + 首个 v5 endpoint |
| Phase 3 | 12-20 周 | 全部业务域迁移（可并行 2-3 人） |
| Phase 4 | 4-6 周 | Cronjob 迁移 |
| Phase 5-6 | 2-4 周 | 灰度上线、CI 退役 |

**总计：约 6-9 个月**（2-3 人团队）

---

## 实施待办清单

| ID | 任务 |
|----|------|
| scaffold-laravel | 在仓库根目录初始化 `Revamp/` Laravel 项目，安装 Sanctum/Predis/Guzzle，配置 PHP 8.3 Docker |
| legacy-auth | 从 MY_Controller 提取 LegacyV3Auth + LegacyAdminAuth middleware，编写签名算法单元测试 |
| infra-db-region | 配置多 region MySQL 连接组 + RegionContext service + ApiResponse 格式 |
| proxy-fallback | 实现 ProxyToLegacy fallback + migrated_routes 配置 + Nginx 分流 |
| v5-sanctum-auth | 实现 v5 Sanctum 认证（login/logout/me）及 RESTful 路由规范 |
| route-generator | 编写脚本将 CI v3 routes + @validate 元数据生成 Laravel legacy_routes 配置 |
| migrate-auth-init | 第一个 domain 迁移：auth-init（login/logout/init_setting）作为端到端验证 |
| migrate-domains | 按优先级分批迁移 profile → catalog → booking → notification → admin → integrations → 其余 |
| integrations-bridges | 迁移外部 Bridge（MBO/Stripe/Zoom/WeChat 等）到 app/Integrations/ |
| cronjob-migration | 将 CI command/cronjob 迁移为 Laravel Artisan Commands |
| testing-ci | 建立契约测试 + CI vs Laravel response diff 测试 + Revamp 独立 CI pipeline |
| cutover-retire | 灰度上线、关闭 proxy、退役旧 CI 应用 |

---

## 首要行动项

1. `composer create-project laravel/laravel Revamp` + Sanctum
2. 编写 `LegacyV3Auth` middleware（从 `MY_Controller` 提取，TDD）
3. 配置多 region database connections
4. 实现 `ProxyToLegacy` + Nginx 分流
5. 迁移 `auth-init` domain 作为第一个端到端验证
6. 编写脚本：CI routes.php → `Revamp/config/legacy_routes.php` + `routes/v3/`
