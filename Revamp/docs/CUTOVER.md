# Revamp API 灰度上线与退役指南

## 灰度切换

1. 使用 `docker-compose.revamp.yml` 启动 Nginx 分流（v3/v5 → Laravel，其余 → CI）
2. 按 region 逐步将流量导向 Revamp：
   - 在负载均衡或 Nginx 配置 weighted upstream
   - 监控 `storage/logs/laravel.log` 中 `Proxying v3 request to legacy CI` 日志量
3. 每完成一个 domain 迁移：
   - 将路由加入 `config/legacy_migrated_routes.php`
   - 运行对比测试确认 response 一致
   - 更新 `docs/openapi.yaml`

## 完成标准

- `legacy_migrated_routes.php` 覆盖全部 ~297 条 v3 路由
- Proxy 错误率 < 0.1%
- v5 客户端全部切换到 Sanctum Bearer token

## 退役旧 CI

1. 关闭 `ProxyToLegacy` middleware（或清空 proxy 目标）
2. 将 cronjob 从 CI `command/` 切换到 `php artisan schedule:run`
3. 移除 `src/` 中无用的 `routes/api/v5.php`
4. 下线 PHP 7.1 `php-fpm` 容器

## 回滚

- Nginx 将 `/api/v3/*` 和 `/api/v5/*` 指回 `src/index.php`
- `migrated_routes` 保持不变，便于再次切换
