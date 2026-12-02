<?php
/**
 * Router for PHP's built-in web server — runs ONLY the API (for development):
 *
 *     php -S localhost:8001 router.php
 *
 * Every /api/... request goes to api/index.php; everything else is a JSON 404.
 * (To open the whole site on one address, use ../dev-router.php instead.)
 */

declare(strict_types=1);

$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if ($path === '/api' || str_starts_with($path, '/api/')) {
    require __DIR__ . '/api/index.php';
    return true;
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['error' => 'Not found. This server only has the /api/... address.']);
return true;
