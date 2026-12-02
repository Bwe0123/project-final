<?php
/**
 * Catalog of all adventures — PAGE CONTROLLER.
 * The filter lists come from the database; the results are loaded with AJAX
 * by js/pages/adventures.js (search, filters, sorting and pages without reloading).
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

View::page('adventures', [
    'title' => 'All adventures — Tropa',
    'description' => 'Search and filter all hiking, rafting, ski, horse riding and camping trips.',
    'css' => 'catalog',
    'nav' => 'adventures',
    'scripts' => ['js/pages/adventures.js'],
], [
    'categories' => (new LookupRepository())->findCategoriesWithCounts(),
]);
