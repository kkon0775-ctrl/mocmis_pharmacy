<?php

// Vercel builds run with VERCEL=1, so Laravel uses /tmp/storage as the
// storage path. Create the directories Laravel resolves before the artisan
// cache commands boot the view compiler.
$storage = getenv('VERCEL') ? '/tmp/storage' : dirname(__DIR__) . '/storage';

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
