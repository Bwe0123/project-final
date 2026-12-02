<?php
/**
 * One API request: method, path, query string (?page=2) and the JSON body.
 *
 *   $request->method              'POST'
 *   $request->path                '/bookings/10452/cancel'   (without the "/api" part)
 *   $request->query('page', 1)    value from the address: ?page=2
 *   $request->input('email')      value from the JSON body
 */

declare(strict_types=1);

final class Request
{
    private const MAX_BODY_BYTES = 6 * 1024 * 1024; // photos come as text, so allow a few MB

    private function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query,
        private readonly array $body
    ) {
    }

    /** Builds the request from PHP's superglobals ($_SERVER, $_GET, php://input). */
    public static function fromGlobals(): self
    {
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            self::readApiPath(),
            $_GET,
            self::readJsonBody()
        );
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $default;
    }

    /** The whole JSON body — handed to a Validator. */
    public function body(): array
    {
        return $this->body;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** The whole query string as an array — handed to a Validator. */
    public function queryParams(): array
    {
        return $this->query;
    }

    public function header(string $name): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return (string) ($_SERVER[$key] ?? '');
    }

    /** "/tropa/api/adventures/5" → "/adventures/5" (works in a sub-folder too). */
    private static function readApiPath(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $apiPath = preg_replace('#^.*?/api(?=/|$)#', '', $path);
        return rtrim($apiPath, '/') ?: '/';
    }

    private static function readJsonBody(): array
    {
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > self::MAX_BODY_BYTES) {
            throw new HttpException(413, 'The data is too big — try a smaller photo');
        }

        $text = file_get_contents('php://input');
        if ($text === '' || $text === false) {
            return [];
        }

        $data = json_decode($text, true);
        if (!is_array($data)) {
            throw HttpException::badRequest('The request is not valid JSON');
        }
        return $data;
    }
}
