<?php
/**
 * Forgot password (two steps) — PAGE CONTROLLER.
 * Step 1: forgot.php — enter the email; step 2: forgot.php?token=... — set a new password.
 * Template: app/Views/pages/forgot.php
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

View::page('forgot', [
    'title' => 'Reset password — Tropa',
    'description' => 'Reset your Tropa password.',
    'css' => 'auth',
    'nav' => '',
    'scripts' => [
        'js/pages/forgot.js',
    ],
]);
