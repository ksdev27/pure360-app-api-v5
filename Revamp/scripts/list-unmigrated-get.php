<?php

$all = [];
foreach (file(__DIR__.'/../config/legacy_routes.php') as $line) {
    if (preg_match("/^\s+'(GET \/api\/v3\/[^']+)'/", $line, $m)) {
        $all[] = $m[1];
    }
}

$migrated = include __DIR__.'/../config/legacy_migrated_routes.php';
$migratedGet = array_values(array_filter($migrated, fn ($r) => str_starts_with($r, 'GET ')));
$notMigrated = array_values(array_diff($all, $migratedGet));

echo 'total GET: '.count($all).PHP_EOL;
echo 'migrated GET: '.count($migratedGet).PHP_EOL;
echo 'not migrated GET: '.count($notMigrated).PHP_EOL;

function groupRoute(string $path): string
{
    if (str_contains($path, '/admin/') || str_contains($path, 'admin_')) {
        return 'admin';
    }
    if (str_contains($path, 'view_schedule') || $path === '/api/v3/get_filter_list'
        || str_contains($path, 'view_') || str_starts_with($path, '/api/v3/view/')) {
        return 'view/catalog';
    }
    if (preg_match('/init|logout|additional_setting|get_app_init|get_allow_purecast/', $path)) {
        return 'auth-init';
    }
    if (preg_match('/get_client|client\/|profile|getMbo/', $path)) {
        return 'profile/client';
    }
    if (preg_match('/booking|schedule|class|waitlist|get_checkin/', $path)) {
        return 'booking/schedule';
    }
    if (preg_match('/badge|notification|push|jpush|get_alert/', $path)) {
        return 'badge/notification';
    }
    if (preg_match('/campaign|referral|voucher|redeem/', $path)) {
        return 'campaign';
    }
    if (preg_match('/cron|testing|cache|db_read|clean|check_cron/', $path)) {
        return 'ops/cron/testing';
    }
    if (preg_match('/zoom|meeting|purecast|wechat|stripe|mbo/', $path)) {
        return 'integrations';
    }
    if (preg_match('/suspend|terminate|penalty|check_in|sign_in|locker|firewall/', $path)) {
        return 'client-lifecycle';
    }

    return 'other';
}

$groups = [];
foreach ($notMigrated as $route) {
    $path = substr($route, 4);
    $groups[groupRoute($path)][] = $path;
}
ksort($groups);

foreach ($groups as $group => $items) {
    sort($items);
    echo PHP_EOL.'=== '.$group.' ('.count($items).') ==='.PHP_EOL;
    foreach ($items as $p) {
        echo $p.PHP_EOL;
    }
}
