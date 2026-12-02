<?php
/**
 * An error that must reach the browser with an HTTP status code.
 *
 * Any layer can throw it; api/index.php turns it into JSON:
 *     { "error": "Wrong password", "field": "password" }   + status 401
 *
 * `field` names the form field that is wrong, so the page shows the
 * message right under that field.
 *
 * The named constructors (badRequest, notFound, ...) make the code read like text:
 *     throw HttpException::notFound('Booking not found');
 */

declare(strict_types=1);

final class HttpException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly ?string $field = null
    ) {
        parent::__construct($message);
    }

    /** 400 — the data sent by the browser is wrong. */
    public static function badRequest(string $message, ?string $field = null): self
    {
        return new self(400, $message, $field);
    }

    /** 401 — the visitor is not logged in. */
    public static function unauthorized(string $message = 'Please log in first', ?string $field = null): self
    {
        return new self(401, $message, $field);
    }

    /** 403 — logged in, but not allowed to do this. */
    public static function forbidden(string $message = 'You do not have permission to do this'): self
    {
        return new self(403, $message);
    }

    /** 404 — the thing does not exist (or belongs to someone else). */
    public static function notFound(string $message = 'Not found'): self
    {
        return new self(404, $message);
    }

    /** 409 — conflicts with data that is already there (email taken, no free places...). */
    public static function conflict(string $message, ?string $field = null): self
    {
        return new self(409, $message, $field);
    }
}
