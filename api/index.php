<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (empty($_SERVER['REMOTE_ADDR'])) {
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
}

// Vercel's /var/task filesystem is read-only; redirect writable Laravel paths to /tmp.
$tmpStorage = '/tmp/storage';
$tmpBootstrapCache = '/tmp/bootstrap/cache';

foreach ([
    $tmpStorage.'/app/public',
    $tmpStorage.'/framework/cache/data',
    $tmpStorage.'/framework/sessions',
    $tmpStorage.'/framework/views',
    $tmpStorage.'/logs',
    $tmpBootstrapCache,
] as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

$envOverrides = [
    'VIEW_COMPILED_PATH' => $tmpStorage.'/framework/views',
    'APP_CONFIG_CACHE' => $tmpBootstrapCache.'/config.php',
    'APP_ROUTES_CACHE' => $tmpBootstrapCache.'/routes.php',
    'APP_EVENTS_CACHE' => $tmpBootstrapCache.'/events.php',
    'APP_PACKAGES_CACHE' => $tmpBootstrapCache.'/packages.php',
    'APP_SERVICES_CACHE' => $tmpBootstrapCache.'/services.php',
];

foreach ($envOverrides as $key => $value) {
    putenv("{$key}={$value}");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->useStoragePath($tmpStorage);

$app->handleRequest(Request::capture());
