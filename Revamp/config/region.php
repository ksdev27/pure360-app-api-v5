<?php

return [

    'default_id' => (int) env('DEFAULT_REGION_ID', 1),

    'regions' => [
        1 => ['id' => 1, 'code' => 'HK', 'name' => 'HongKong', 'timezone' => 'Asia/Hong_Kong'],
        2 => ['id' => 2, 'code' => 'SG', 'name' => 'Singapore', 'timezone' => 'Asia/Singapore'],
        3 => ['id' => 3, 'code' => 'TW', 'name' => 'Taiwan', 'timezone' => 'Asia/Taipei'],
        4 => ['id' => 4, 'code' => 'CN', 'name' => 'China', 'timezone' => 'Asia/Shanghai'],
    ],

    'db_hosts' => [
        1 => [
            'host' => env('DB_REGION_1_HOST', env('DB_HOST', '127.0.0.1')),
            'host_ro' => env('DB_REGION_1_HOST_RO', env('DB_HOST', '127.0.0.1')),
            'username' => env('DB_REGION_1_USERNAME', env('DB_USERNAME', 'root')),
            'password' => env('DB_REGION_1_PASSWORD', env('DB_PASSWORD', '')),
        ],
        2 => [
            'host' => env('DB_REGION_2_HOST', env('DB_HOST', '127.0.0.1')),
            'host_ro' => env('DB_REGION_2_HOST_RO', env('DB_HOST', '127.0.0.1')),
            'username' => env('DB_REGION_2_USERNAME', env('DB_USERNAME', 'root')),
            'password' => env('DB_REGION_2_PASSWORD', env('DB_PASSWORD', '')),
        ],
        3 => [
            'host' => env('DB_REGION_3_HOST', env('DB_HOST', '127.0.0.1')),
            'host_ro' => env('DB_REGION_3_HOST_RO', env('DB_HOST', '127.0.0.1')),
            'username' => env('DB_REGION_3_USERNAME', env('DB_USERNAME', 'root')),
            'password' => env('DB_REGION_3_PASSWORD', env('DB_PASSWORD', '')),
        ],
        4 => [
            'host' => env('DB_REGION_4_HOST', env('DB_HOST', '127.0.0.1')),
            'host_ro' => env('DB_REGION_4_HOST_RO', env('DB_HOST', '127.0.0.1')),
            'username' => env('DB_REGION_4_USERNAME', env('DB_USERNAME', 'root')),
            'password' => env('DB_REGION_4_PASSWORD', env('DB_PASSWORD', '')),
        ],
    ],

    'databases' => [
        'general' => env('DB_GENERAL_DATABASE', 'pure1_general'),
        'pure360' => env('DB_PURE360_DATABASE', 'pure1_360'),
        'clients' => env('DB_CLIENTS_DATABASE', 'pure_clients'),
    ],

];
