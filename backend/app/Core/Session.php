<?php
/**
 * PHP session with safe settings.
 *
 * The browser keeps only a random session id in a cookie; the data
 * (who is logged in, the CSRF token) stays on the server in $_SESSION.
 */

declare(strict_types=1);

final class Session
{
    private const COOKIE_NAME = 'TROPA_SESSION';
    private const IDLE_TIMEOUT_SECONDS = 2 * 60 * 60;   // forget the login after 2 hours without activity

    public static function start(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');    // ignore session ids the server didn't create
        ini_set('session.use_only_cookies', '1');   // never take the session id from the URL
        session_name(self::COOKIE_NAME);
        session_set_cookie_params([
            'lifetime' => 0,               // until the browser is closed
            'path' => '/',
            'secure' => self::isHttps(),   // on HTTPS the cookie is never sent over plain HTTP
            'httponly' => true,            // page scripts can't read it, so XSS can't steal it
            'samesite' => 'Lax',           // other sites can't send it with their forms
        ]);
        session_start();

        self::clearIfIdle();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** A new session id after login protects against "session fixation" attacks. */
    public static function regenerateId(): void
    {
        session_regenerate_id(true);
    }

    /** Logout: deletes the session data on the server and the cookie in the browser. */
    public static function destroy(): void
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
        session_destroy();
    }

    public static function isHttps(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        $forwardedProtocol = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';   // behind a hosting proxy
        return ($https !== '' && $https !== 'off') || $forwardedProtocol === 'https';
    }

    private static function clearIfIdle(): void
    {
        $lastActivity = $_SESSION['last_activity'] ?? null;
        if ($lastActivity !== null && time() - $lastActivity > self::IDLE_TIMEOUT_SECONDS) {
            session_unset();
            session_regenerate_id(true);
        }
        $_SESSION['last_activity'] = time();
    }
}
