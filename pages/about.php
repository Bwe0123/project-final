<?php
/**
 * About the project — PAGE CONTROLLER.
 * Template: app/Views/pages/about.php
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

View::page('about', [
    'title' => 'About — Tropa',
    'description' => 'Who we are and how we pick and rate our adventures.',
    'css' => 'info',
    'nav' => 'about',
    'scripts' => [],
]);
