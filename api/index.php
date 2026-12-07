<?php

// Default non-rahasia untuk Vercel. Env var di dashboard Vercel selalu menang.
$defaults = [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'LOG_CHANNEL' => 'stderr',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'database',
    'CACHE_STORE' => 'database',
    'SESSION_SECURE_COOKIE' => 'true',
    // Vercel: filesystem read-only, hanya /tmp yang bisa ditulis.
    'LARAVEL_STORAGE_PATH' => '/tmp/storage',
    'VIEW_COMPILED_PATH' => '/tmp',
    // bootstrap/cache read-only di Vercel: cache Laravel ditulis ke /tmp.
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
];

foreach ($defaults as $key => $value) {
    if (getenv($key) === false && !isset($_ENV[$key]) && !isset($_SERVER[$key])) {
        putenv("$key=$value");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

// LARAVEL_STORAGE_PATH dibaca Laravel dari $_ENV; pastikan terisi walau env dari dashboard.
if (!isset($_ENV['LARAVEL_STORAGE_PATH'])) {
    $_ENV['LARAVEL_STORAGE_PATH'] = getenv('LARAVEL_STORAGE_PATH') ?: '/tmp/storage';
}

foreach (['app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $dir) {
    @mkdir($_ENV['LARAVEL_STORAGE_PATH'] . '/' . $dir, 0777, true);
}

require __DIR__ . '/../public/index.php';
