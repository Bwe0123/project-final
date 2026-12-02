<?php
/**
 * Contact form — PAGE CONTROLLER.
 * Template: app/Views/pages/contact.php
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

View::page('contact', [
    'title' => 'Contact — Tropa',
    'description' => 'Get in touch with the Tropa team.',
    'css' => 'info',
    'nav' => '',
    'scripts' => [
        'js/pages/contact.js',
    ],
]);
