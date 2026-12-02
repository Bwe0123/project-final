<?php
/**
 * Privacy and terms — PAGE CONTROLLER.
 * Template: app/Views/pages/legal.php
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

View::page('legal', [
    'title' => 'Privacy & terms — Tropa',
    'description' => 'Privacy policy and terms of use of Tropa.',
    'css' => 'info',
    'nav' => '',
    'scripts' => [],
]);
