<?php

/**
 * Vercel Serverless entrypoint (repo root).
 *
 * This repository keeps the Laravel app in `clim8bit-backend/`.
 * We delegate everything to Laravel's public front controller.
 */

// If running in Vercel serverless environment, setup writable directories in /tmp
if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL')) {
    $storageDirs = [
        '/tmp/storage/framework/views',
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/logs',
        '/tmp/bootstrap/cache',
    ];

    foreach ($storageDirs as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    // Copy bootstrap files into writable /tmp/bootstrap
    $sourceBootstrap = __DIR__ . '/../clim8bit-backend/bootstrap';
    $targetBootstrap = '/tmp/bootstrap';
    if (file_exists($sourceBootstrap . '/providers.php') && !file_exists($targetBootstrap . '/providers.php')) {
        @copy($sourceBootstrap . '/providers.php', $targetBootstrap . '/providers.php');
    }
    if (file_exists($sourceBootstrap . '/app.php') && !file_exists($targetBootstrap . '/app.php')) {
        @copy($sourceBootstrap . '/app.php', $targetBootstrap . '/app.php');
    }
    if (file_exists($sourceBootstrap . '/cache/packages.php') && !file_exists($targetBootstrap . '/cache/packages.php')) {
        @copy($sourceBootstrap . '/cache/packages.php', $targetBootstrap . '/cache/packages.php');
    }
    if (file_exists($sourceBootstrap . '/cache/services.php') && !file_exists($targetBootstrap . '/cache/services.php')) {
        @copy($sourceBootstrap . '/cache/services.php', $targetBootstrap . '/cache/services.php');
    }

    // Prepare SQLite database in /tmp
    $sourceDb = __DIR__ . '/../clim8bit-backend/database/database.sqlite';
    $targetDb = '/tmp/database.sqlite';
    if (!file_exists($targetDb)) {
        if (file_exists($sourceDb)) {
            @copy($sourceDb, $targetDb);
        } else {
            @touch($targetDb);
        }
    }

    $envOverrides = [
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => $targetDb,
        'APP_STORAGE' => '/tmp/storage',
        'APP_BOOTSTRAP_PATH' => '/tmp/bootstrap',
        'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
        'SESSION_DRIVER' => 'cookie',
        'DB_AUTO_MIGRATE' => 'true',
        'CACHE_STORE' => 'file', // Survives between requests while an instance is warm.
        'LOG_CHANNEL' => 'stderr',
    ];

    foreach ($envOverrides as $k => $v) {
        putenv("{$k}={$v}");
        $_ENV[$k] = $v;
        $_SERVER[$k] = $v;
    }

    // This file lives in /api, so Laravel would treat "/api" as the site's base path
    // and drop it from URLs such as /api/favorites. Report it as running from the root.
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['PHP_SELF'] = '/index.php';
}

require __DIR__ . '/../clim8bit-backend/public/index.php';

