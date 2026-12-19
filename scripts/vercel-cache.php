<?php

// Build Laravel caches for the Vercel PHP runtime.
//
// Vercel builds run with VERCEL=1, so Laravel uses /tmp/storage as the
// storage path. Create the directories Laravel resolves before the artisan
// cache commands boot the view compiler.
$isVercel = (bool) getenv('VERCEL');
$storage = $isVercel ? '/tmp/storage' : dirname(__DIR__) . '/storage';

$dirs = [
    $storage . '/framework/views',
    $storage . '/framework/cache/data',
    $storage . '/framework/sessions',
    $storage . '/logs',
    $storage . '/app/public',
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

$compiled = getenv('VIEW_COMPILED_PATH') ?: $storage . '/framework/views';

if ($compiled !== '' && !is_dir($compiled)) {
    @mkdir($compiled, 0755, true);
}

// The vercel.json env block is not applied during the build, so set the
// production values that the config cache must contain.
if ($isVercel) {
    $defaults = [
        'SESSION_DRIVER' => 'cookie',
        'CACHE_STORE' => 'file',
        'CACHE_PATH' => '/tmp/laravel-cache',
        'LOG_CHANNEL' => 'stderr',
        'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
    ];

    foreach ($defaults as $key => $value) {
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

$root = dirname(__DIR__);
$artisan = escapeshellarg($root . '/artisan');
$php = escapeshellarg(PHP_BINARY);

foreach (['config:cache', 'route:cache', 'event:cache'] as $command) {
    passthru($php . ' ' . $artisan . ' ' . $command, $status);

    if ($status !== 0) {
        exit($status);
    }
}

if (!$isVercel) {
    return;
}

// The build runs from a temporary directory such as /vercel/path0, but the
// function runs from /var/task/user. Rewrite build-time absolute paths in the
// generated caches so they point to the runtime location.
$buildBase = realpath($root);
$runtimeBase = '/var/task/user';

if ($buildBase === false || $buildBase === $runtimeBase) {
    return;
}

foreach (glob($root . '/bootstrap/cache/*.php') as $file) {
    $contents = file_get_contents($file);

    if ($contents === false) {
        continue;
    }

    $needles = array_unique([$buildBase, addcslashes($buildBase, '\\')]);
    $hasPath = false;

    foreach ($needles as $needle) {
        if (strpos($contents, $needle) !== false) {
            $hasPath = true;
            break;
        }
    }

    if (!$hasPath) {
        continue;
    }

    file_put_contents($file, str_replace($needles, $runtimeBase, $contents));
}
