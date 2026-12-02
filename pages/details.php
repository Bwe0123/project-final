<?php
/**
 * One adventure — PAGE CONTROLLER.   pages/details.php?id=5
 *
 * The adventure and the similar trips are rendered here on the server.
 * The reviews and the "Save" button work through AJAX (js/pages/details.js),
 * so they change without reloading the page.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

const SIMILAR_TRIPS_COUNT = 3;

$adventureId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;   // "abc" or a missing id → 0
$adventures = new AdventureRepository();
$adventure = $adventures->findById($adventureId)
    ?? throw HttpException::notFound("We couldn't find this adventure. It may have been removed.");

$user = Auth::user();

View::page('details', [
    'title' => $adventure['title'] . ' — Tropa',
    'description' => $adventure['short'],
    'css' => 'details',
    'nav' => 'adventures',
    'scripts' => ['js/pages/details.js'],
], [
    'adventure' => $adventure,
    'similar' => $adventures->findSimilar($adventure, SIMILAR_TRIPS_COUNT),
    'isGuest' => $user === null,
    'isFavorite' => $user !== null && (new FavoriteRepository())->isFavorite($user['id'], $adventure['id']),
]);
