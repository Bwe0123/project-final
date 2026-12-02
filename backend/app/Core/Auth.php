<?php
/**
 * Who is logged in, and role-based access control (guest / user / admin).
 *
 * The session keeps only the user's id. The user itself is read from the
 * database on every request, so a changed role or a deleted account takes
 * effect immediately.
 *
 * Guards — call them at the top of a controller method:
 *   Auth::requireUser()   → 401 for guests
 *   Auth::requireAdmin()  → 403 for non-admins
 * (The website decides by itself which pages to show; the server checks again on every request.)
 */

declare(strict_types=1);

final class Auth
{
    private const SESSION_KEY = 'user_id';

    private static ?array $user = null;
    private static bool $isUserLoaded = false;

    /** The logged in user, or null for guests (loaded once per request). */
    public static function user(): ?array
    {
        if (!self::$isUserLoaded) {
            $userId = Session::get(self::SESSION_KEY);
            self::$user = $userId === null ? null : (new UserRepository())->findById($userId);
            self::$isUserLoaded = true;
        }
        return self::$user;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? null) === 'admin';
    }

    public static function logIn(int $userId): void
    {
        Session::regenerateId();
        Session::set(self::SESSION_KEY, $userId);
        self::$isUserLoaded = false;
    }

    public static function logOut(): void
    {
        Session::destroy();
        self::$user = null;
        self::$isUserLoaded = true;
    }

    public static function requireUser(): array
    {
        return self::user() ?? throw HttpException::unauthorized();
    }

    public static function requireAdmin(): array
    {
        $user = self::requireUser();
        if ($user['role'] !== 'admin') {
            throw HttpException::forbidden('Only administrators can do this');
        }
        return $user;
    }
}
