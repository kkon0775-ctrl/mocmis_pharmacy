<?php

putenv('VERCEL=1');
$_ENV['VERCEL'] = '1';
$_SERVER['VERCEL'] = '1';

// Keep ephemeral Vercel state out of TiDB during request bootstrap.
foreach ([
    'SESSION_DRIVER' => 'cookie',
    'CACHE_STORE' => 'array',
] as $key => $value) {
    putenv($key . '=' . $value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

// Prepare required storage directory structure in ephemeral /tmp for Vercel Serverless
$storage = '/tmp/storage';
$dirs = [
    $storage . '/framework/views',
    $storage . '/framework/cache',
    $storage . '/framework/cache/data',
    $storage . '/framework/sessions',
    $storage . '/logs',
    $storage . '/app/public',
    '/tmp/laravel-cache',
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// Forward Vercel requests to normal Laravel public index.php
require __DIR__ . '/../public/index.php';
