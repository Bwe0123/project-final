<?php
/**
 * One place that decides what the visitor sees when something goes wrong.
 *
 *  - PHP warnings become exceptions, so a problem never leaves a half-broken page;
 *  - API errors become JSON with a proper status code (400, 401, 403, 404, 409, 500...);
 *  - page errors show a friendly error page;
 *  - database errors caused by wrong data become clear messages (e.g. 409 "already exists");
 *  - details of unexpected errors go to the server log, never to the visitor.
 */

declare(strict_types=1);

final class ErrorHandler
{
    // PostgreSQL error codes (SQLSTATE) that are caused by wrong data, not by a bug
    private const UNIQUE_VIOLATION = '23505';
    private const FOREIGN_KEY_VIOLATION = '23503';
    private const CHECK_VIOLATION = '23514';
    private const NOT_NULL_VIOLATION = '23502';
    private const VALUE_TOO_LONG = '22001';
    private const NUMBER_OUT_OF_RANGE = '22003';
    private const CONNECTION_ERROR_PREFIX = '08';

    public static function register(): void
    {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;   // this kind of message is switched off
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
        set_exception_handler([self::class, 'showErrorPage']);
    }

    /** API: any exception → JSON { "error": "...", "field": ... } with its status code. */
    public static function sendApiError(Throwable $error): never
    {
        $httpError = self::toHttpException($error);
        Response::json(['error' => $httpError->getMessage(), 'field' => $httpError->field], $httpError->status);
    }

    /** Pages: shows the error page. PHP calls it for every exception that nobody caught. */
    public static function showErrorPage(Throwable $error): void
    {
        $httpError = self::toHttpException($error);
        http_response_code($httpError->status);
        View::errorPage($httpError->status, $httpError->getMessage());
    }

    private static function toHttpException(Throwable $error): HttpException
    {
        if ($error instanceof HttpException) {
            return $error;
        }
        if ($error instanceof PDOException) {
            return self::fromDatabaseError($error);
        }
        self::log($error);
        return new HttpException(500, 'Something went wrong on the server. Please try again later.');
    }

    private static function fromDatabaseError(PDOException $error): HttpException
    {
        $sqlState = (string) ($error->errorInfo[0] ?? $error->getCode());

        if (str_starts_with($sqlState, self::CONNECTION_ERROR_PREFIX) || str_contains($error->getMessage(), 'SQLSTATE[08')) {
            self::log($error);
            return new HttpException(503, 'The database is not available right now. Please try again in a minute.');
        }

        return match ($sqlState) {
            self::UNIQUE_VIOLATION => HttpException::conflict('This record already exists.'),
            self::FOREIGN_KEY_VIOLATION => HttpException::conflict('This record is linked to other data, so it can\'t be changed like this.'),
            self::CHECK_VIOLATION,
            self::NOT_NULL_VIOLATION,
            self::VALUE_TOO_LONG,
            self::NUMBER_OUT_OF_RANGE => HttpException::badRequest('Some values are not allowed. Please check the form.'),
            default => self::unexpectedDatabaseError($error),
        };
    }

    private static function unexpectedDatabaseError(PDOException $error): HttpException
    {
        self::log($error);
        return new HttpException(500, 'A database error happened. Please try again later.');
    }

    private static function log(Throwable $error): void
    {
        error_log(sprintf(
            '[Tropa] %s: %s in %s:%d',
            $error::class,
            $error->getMessage(),
            $error->getFile(),
            $error->getLine()
        ));
    }
}
