<?php
/**
 * Sending answers to the browser. Every method ends the request (return type "never").
 */

declare(strict_types=1);

final class Response
{
    /** Sends data as JSON, e.g. Response::json(['ok' => true]). */
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');          // personal data must not stay in caches
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    /** Sends the browser to another page of the site. */
    public static function redirect(string $location): never
    {
        header('Location: ' . $location);
        exit;
    }
}
