<?php
/**
 * Create an account — PAGE CONTROLLER.
 * A user who is already logged in is sent to their profile.
 * The form is sent with fetch by js/pages/register.js to POST /api/register.
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

if (Auth::user() !== null) {
    Response::redirect(url('profile.php'));
}

View::page('register', [
    'title' => 'Create an account — Tropa',
    'description' => 'Create a free account to save your travel preferences and book trips.',
    'css' => 'auth',
    'scripts' => ['js/pages/register.js'],
]);
