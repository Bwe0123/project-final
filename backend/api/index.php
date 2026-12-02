<?php
/**
 * API FRONT CONTROLLER — every request to /api/... comes to this one file.
 *
 *   browser (fetch) → api/index.php → Router → Controller → Service → Repository → PostgreSQL
 *                  ←──────────────────────────── JSON ←─────────────────────────────────┘
 *
 * Errors from any layer are caught here and sent back as JSON with a status code.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

try {
    $request = Request::fromGlobals();
    Csrf::verify($request);

    $router = require APP_PATH . '/routes.php';
    Response::json($router->dispatch($request));
} catch (Throwable $error) {
    ErrorHandler::sendApiError($error);
}
