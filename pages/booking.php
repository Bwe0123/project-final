<?php
/**
 * Booking form — PAGE CONTROLLER.   pages/booking.php?id=5   (logged in users only)
 *
 * The trip summary is rendered here. js/pages/booking.js counts the price live,
 * asks the server how many places are left on the chosen date (AJAX) and sends
 * the booking. The server checks everything again (BookingService).
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$user = Auth::requireUserOnPage();

$adventureId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$adventure = (new AdventureRepository())->findById($adventureId)
    ?? throw HttpException::notFound('This booking link is broken or the trip was removed.');

View::page('booking', [
    'title' => 'Book: ' . $adventure['title'] . ' — Tropa',
    'description' => 'Book ' . $adventure['title'] . ' with a local guide.',
    'css' => 'booking',
    'nav' => 'adventures',
    'scripts' => ['js/pages/booking.js'],
], [
    'adventure' => $adventure,
    'user' => $user,
    'earliestDate' => new DateTimeImmutable('tomorrow'),
    'latestDate' => new DateTimeImmutable('today +1 year'),
]);
