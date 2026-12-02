<?php
/**
 * Booking details / "Booking received" — PAGE CONTROLLER.
 *   pages/confirmation.php?id=10042        (&new=1 right after booking)
 *
 * Only the owner of the booking (or an admin) can open it. Someone else's
 * booking gives the same 404 page as a booking that doesn't exist, so
 * nobody can find out which booking numbers are real.
 */

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

$user = Auth::requireUserOnPage();

$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$booking = (new BookingService())->findVisibleBooking($user, $bookingId);

View::page('confirmation', [
    'title' => 'Booking #' . $booking['id'] . ' — Tropa',
    'css' => 'booking',
    'nav' => 'profile',
], [
    'booking' => $booking,
    'isNew' => isset($_GET['new']),
]);
