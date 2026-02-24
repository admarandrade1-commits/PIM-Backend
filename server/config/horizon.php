<?php

use Illuminate\Support\Str;

return [
    'domain' => null,
    'path'   => 'horizon',

    'defaults' => [
        'supervisor-import' => [
            'connection'   => 'redis',
            'queue'        => ['import'],
            'balance'      => 'auto',
            'maxProcesses' => 3,
            'maxTime'      => 600,
            'tries'        => 2,
            'timeout'      => 300,
        ],
        'supervisor-default' => [
            'connection'   => 'redis',
            'queue'        => ['default'],
            'balance'      => 'auto',
            'maxProcesses' => 2,
            'tries'        => 3,
            'timeout'      => 60,
        ],
    ],

    'environments' => [
        'production' => [
            'supervisor-import'  => ['maxProcesses' => 5],
            'supervisor-default' => ['maxProcesses' => 3],
        ],
        'local' => [
            'supervisor-import'  => ['maxProcesses' => 3],
            'supervisor-default' => ['maxProcesses' => 2],
        ],
    ],

    'waits' => [
        'redis:import'  => 60,
        'redis:default' => 30,
    ],

    'trim' => [
        'recent'        => 60,
        'pending'       => 60,
        'completed'     => 60,
        'recent_failed' => 10080, // 7 días
        'failed'        => 10080,
        'monitored'     => 10080,
    ],

    'silenced'  => [],
    'metrics'   => ['trim_snapshots' => ['job' => 24, 'queue' => 24]],
    'fast_termination' => false,
    'memory_limit' => 128,
    'middleware' => ['web'],
    'owner'      => env('HORIZON_OWNER', 'pim'),

    'prefix' => env(
        'HORIZON_PREFIX',
        Str::slug(env('APP_NAME', 'laravel'), '_') . '_horizon:'
    ),
];
