<?php
/**
 * Protection against CSRF (cross-site request forgery).
 *
 * The danger: a foreign website makes your browser send a request to our
 * site — the browser adds our session cookie automatically.
 *
 * The defence: every page gets a secret random token in
 *     <meta name="csrf-token" content="...">
 * and js/core/api.js sends it in the X-CSRF-Token header with every request
 * that changes data. A foreign site can't read our pages, so it can't know the token.
 */

declare(strict_types=1);

final class Csrf
{
    private const SESSION_KEY = 'csrf_token';
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];   // these only read data

    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);
        if ($token === null) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }
        return $token;
    }

    public static function verify(Request $request): void
    {
        if (in_array($request->method, self::SAFE_METHODS, true)) {
            return;
        }

        $expectedToken = Session::get(self::SESSION_KEY);
        $sentToken = $request->header('X-CSRF-Token');

        // hash_equals compares in constant time, so timing doesn't reveal the token
        if ($expectedToken === null || !hash_equals($expectedToken, $sentToken)) {
            throw HttpException::forbidden('Your session has expired. Please reload the page and try again.');
        }
    }
}
