<?php
/**
 * Small helper functions of the backend.
 *
 * The backend is a pure JSON API: it does not render pages. The website is a
 * separate static project (../frontend) that calls this API.
 */

declare(strict_types=1);

/**
 * A link to a page of the website (the frontend), e.g. for the password reset e-mail:
 * frontend_url('forgot.html?token=abc') -> "https://tropa.vercel.app/forgot.html?token=abc".
 *
 * The address of the website is the setting app.url (environment variable APP_URL).
 * Without it we guess from the request, which is right only when the website and
 * the API share one address (the local development server).
 */
function frontend_url(string $path): string
{
    $configuredUrl = Config::get('app.url');
    if ($configuredUrl) {
        return rtrim($configuredUrl, '/') . '/' . $path;
    }

    $scheme = Session::isHttps() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . '/' . $path;
}
