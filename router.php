<?php
/**
 * Router for PHP's built-in web server (for development):
 *
 *     php -S localhost:8000 router.php
 *
 * It does what .htaccess does on Apache:
 *   1. /api/...           → api/index.php (the API front controller);
 *   2. private folders    → 404 (the code, the SQL files, the tests and the passwords stay private);
 *   3. existing files     → served as they are (pages, CSS, JS, images);
 *   4. anything else      → the "page not found" page.
 */

declare(strict_types=1);

const PRIVATE_PATHS = ['app', 'database', 'tests', 'docs', 'config.local.php', 'config.example.php',
    'router.php', 'Dockerfile', 'docker-compose.yml', 'README.md'];

$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$firstPart = explode('/', ltrim($path, '/'))[0];

if ($firstPart === 'api') {
    require __DIR__ . '/api/index.php';
    return true;
}

$isPrivate = in_array($firstPart, PRIVATE_PATHS, true) || str_starts_with($firstPart, '.');
$file = realpath(__DIR__ . $path);
$isInsideProject = $file !== false && str_starts_with($file, __DIR__);

if (!$isPrivate && $isInsideProject && (is_file($file) || is_file($file . '/index.php'))) {
    return false;   // the built-in server sends the file (or runs the PHP page) itself
}

http_response_code(404);
require __DIR__ . '/app/bootstrap.php';
View::errorPage(404, "We couldn't find this page.");
return true;
