<?php
/**
 * Log in — PAGE CONTROLLER.
 * A user who is already logged in goes straight on (to ?next= or the home page).
 * The form is sent with fetch by js/pages/login.js to POST /api/login.
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (Auth::user() !== null) {
    Response::redirect(url(next_page_after_login()));
}

View::page('login', [
    'title' => 'Log in — Tropa',
    'description' => 'Log in to your Tropa account to see your bookings and personal trip picks.',
    'css' => 'auth',
    'scripts' => ['js/pages/login.js'],
]);
