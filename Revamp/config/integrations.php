<?php

return [
    'mbo' => [
        'base_url' => env('MBO_API_BASE_URL', ''),
        'api_key' => env('MBO_API_KEY', ''),
    ],
    'payment' => [
        'base_url' => env('PAYMENT_API_BASE_URL', ''),
        'token' => env('PAYMENT_API_TOKEN', ''),
    ],
    'etl' => [
        'base_url' => env('ETL_API_BASE_URL', ''),
    ],
    'zoom' => [
        'base_url' => env('ZOOM_API_BASE_URL', 'https://api.zoom.us/v2'),
        'token' => env('ZOOM_API_TOKEN', ''),
    ],
    'wechat' => [
        'base_url' => env('WECHAT_API_BASE_URL', 'https://api.weixin.qq.com'),
        'app_id' => env('WECHAT_APP_ID', ''),
        'secret' => env('WECHAT_APP_SECRET', ''),
    ],
    'admin_panel' => [
        'base_url' => env('ADMIN_PANEL_API_BASE_URL', ''),
    ],
];
