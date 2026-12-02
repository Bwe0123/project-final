<?php
/**
 * My profile — PAGE CONTROLLER (logged in users only; guests go to the login page).
 * The data is loaded by js/pages/profile.js from the API.
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

Auth::requireUserOnPage();

View::page('profile', [
    'title' => 'My profile — Tropa',
    'description' => 'Your details, travel preferences, saved trips and bookings.',
    'css' => 'profile',
    'nav' => 'profile',
    'scripts' => ['js/pages/profile.js'],
]);
