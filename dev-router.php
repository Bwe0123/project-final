<?php
/**
 * Whole site on ONE address for local development (website + API):
 *
 *     php -S localhost:8000 dev-router.php
 *
 *   /api/...        → backend/api/index.php   (the PHP API, the part that goes to Render)
 *   everything else → frontend/               (the static website, the part that goes to Vercel)
 *
 * On the internet the same split is done by frontend/vercel.json (it forwards /api/... to Render).
 */

declare(strict_types=1);

const FRONTEND_PATH = __DIR__ . '/frontend';

$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if ($path === '/api' || str_starts_with($path, '/api/')) {
    chdir(__DIR__ . '/backend/api');
    require __DIR__ . '/backend/api/index.php';
    return true;
}

$file = realpath(FRONTEND_PATH . $path);
if ($file !== false && is_dir($file)) {
    $file = realpath($file . '/index.html');
}

if ($file !== false && is_file($file) && str_starts_with($file, FRONTEND_PATH . '/')) {
    $types = [
        'html' => 'text/html; charset=utf-8', 'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8', 'json' => 'application/json',
        'svg' => 'image/svg+xml', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png', 'webp' => 'image/webp', 'ico' => 'image/x-icon',
    ];
    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
    readfile($file);
    return true;
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
readfile(FRONTEND_PATH . '/404.html');
return true;
