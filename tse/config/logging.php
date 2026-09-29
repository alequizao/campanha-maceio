<?php

use Monolog\Handler\StreamHandler;

return [
    'default'     => env('LOG_CHANNEL', 'daily'),
    'deprecations'=> env('LOG_DEPRECATIONS_CHANNEL', 'null'),
    'channels' => [
        'stack'   => ['driver' => 'stack', 'channels' => ['daily'], 'ignore_exceptions' => false],
        'single'  => ['driver' => 'single', 'path' => storage_path('logs/laravel.log'), 'level' => env('LOG_LEVEL', 'debug')],
        'daily'   => ['driver' => 'daily',  'path' => storage_path('logs/laravel.log'), 'level' => env('LOG_LEVEL', 'debug'), 'days' => 14],
        'stderr'  => ['driver' => 'monolog','handler' => StreamHandler::class, 'with' => ['stream' => 'php://stderr']],
        'null'    => ['driver' => 'monolog','handler' => Monolog\Handler\NullHandler::class],
        'emergency' => ['path' => storage_path('logs/laravel.log')],
    ],
];
