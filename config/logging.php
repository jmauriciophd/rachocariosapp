<?php

return [
    'default' => env('LOG_CHANNEL', 'single'),
    'channels' => [
        'single' => ['driver' => 'single', 'path' => storage_path('logs/laravel.log'), 'level' => env('LOG_LEVEL', 'info')],
        'rancho_audit' => [
            'driver' => 'daily',
            'path' => storage_path('logs/rancho-audit.log'),
            'level' => 'info',
            'days' => 30,
        ],
    ],
];
