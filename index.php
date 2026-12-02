<?php
/**
 * Home page — PAGE CONTROLLER.
 * Loads the numbers, the categories and the popular trips from the database;
 * the template (app/Views/pages/home.php) shows them.
 */

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

const POPULAR_TRIPS_COUNT = 6;

$adventures = new AdventureRepository();

View::page('home', [
    'title' => 'Tropa — adventures around Kazakhstan, picked for you',
    'description' => 'Find hikes, rafting, ski days and camping trips around Kazakhstan that match your fitness, budget and dates.',
    'css' => 'home',
    'nav' => 'home',
    'scripts' => [
        'js/services/recommendation.js',
        'js/pages/home.js',
    ],
], [
    'numbers' => $adventures->findCatalogNumbers(),
    'categories' => (new LookupRepository())->findCategoriesWithCounts(),
    'popular' => $adventures->findPopular(POPULAR_TRIPS_COUNT),
    'accessDenied' => isset($_GET['denied']),
]);
