<?php

declare(strict_types=1);

/**
 * Router for PHP's built-in web server.
 *
 * Serves existing static files (Swagger UI, openapi.json) as-is and forwards
 * everything else to the front controller. Not used by real web servers
 * (nginx/apache), which are configured to point at public/index.php directly.
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

// Directory request (e.g. /docs/) → serve its index.html if present.
if (is_dir($file) && is_file(rtrim($file, '/') . '/index.html')) {
    require rtrim($file, '/') . '/index.html';
    return true;
}

if ($path !== '/' && is_file($file)) {
    return false; // Let the built-in server serve the static asset.
}

require __DIR__ . '/index.php';
