<?php

declare(strict_types=1);
/**
 * router.php — front controller for PHP's built-in server.
 *
 *   php -S localhost:8000 router.php
 *
 * Existing files are served as-is; everything else gets the friendly
 * 404 page (mirrors the Apache ErrorDocument behaviour).
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$file = __DIR__ . $path;

// Never serve dotfiles, database storage, or raw SQL files.
if (preg_match('#^/(?:\.|storage/|sql/)#', $path) === 1) {
    http_response_code(404);
    chdir(__DIR__);
    require __DIR__ . '/404.php';
    return true;
}

if ($path !== '/' && is_file($file)) {
    return false; // let the built-in server serve the real file
}

if ($path === '/' || is_dir($file)) {
    $index = rtrim($file, '/\\') . '/index.php';
    if (is_file($index)) {
        chdir(dirname($index));
        require $index;
        return true;
    }
}

http_response_code(404);
chdir(__DIR__);
require __DIR__ . '/404.php';
return true;
