<?php
/**
 * Find my trip (the quiz) — PAGE CONTROLLER.
 * The activity chips come from the database; js/pages/recommend.js scores the trips.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

View::page('recommend', [
    'title' => 'Find my trip — Tropa',
    'description' => 'Answer six quick questions and get trips around Kazakhstan ranked by how well they fit you.',
    'css' => 'recommend',
    'nav' => 'recommend',
    'scripts' => [
        'js/services/recommendation.js',
        'js/pages/recommend.js',
    ],
], [
    'categories' => (new LookupRepository())->findCategoriesWithCounts(),
]);
