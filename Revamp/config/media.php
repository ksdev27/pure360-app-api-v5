<?php

return [
    'is_china' => (bool) env('IS_CHINA', false),
    'legacy_env' => env('LEGACY_API_ENV', env('APP_ENV', 'production')),
    'buckets' => [
        'uat' => [
            'china' => 'purecn-uat',
            'default' => 'uat360-public',
        ],
        'production' => [
            'china' => 'purecn',
            'default' => 'pure360-public',
        ],
    ],
];
