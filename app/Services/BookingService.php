<?php
/**
 * Business rules of bookings — the core logic of the project.
 *
 *  - the price is always counted HERE, never taken from the browser;
 *  - a trip date must be tomorrow or later, at most one year ahead, in the trip's season;
 *  - a departure has a limited number of places (group_max) shared by all bookings of that date;
 *  - a status can only move forward:  Pending → Confirmed → Completed
 *                                         ↘          ↘
 *                                        Cancelled  Cancelled
 *  - a customer can cancel only their own active booking, at least 48 hours before the trip;
 *  - every status change is written to booking_status_history in the SAME transaction.
 */

declare(strict_types=1);

final class BookingService
{
    public const STATUSES = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
    public const GEAR_PRICE_PER_PERSON = 4000;
    public const PICKUP_PRICE_PER_GROUP = 6000;
    public const NOTES_MAX_LENGTH = 300;

    private const FREE_CANCELLATION_DAYS = 2;
    private const ALLOWED_STATUS_CHANGES = [
        'Pending' => ['Confirmed', 'Cancelled'],
        'Confirmed' => ['Completed', 'Cancelled'],
        'Completed' => [],
        'Cancelled' => [],
    ];

    private BookingRepository $bookings;
    private AdventureRepository $adventures;
    private UserRepository $users;

    public function __construct()
    {
        $this->bookings = new BookingRepository();
        $this->adventures = new AdventureRepository();
        $this->users = new UserRepository();
    }

    public static function calculateTotal(int $pricePerPerson, int $people, bool $withGear, bool $withPickup): int
    {
        $total = $pricePerPerson * $people;
        if ($withGear) {
            $total += self::GEAR_PRICE_PER_PERSON * $people;
        }
        if ($withPickup) {
            $total += self::PICKUP_PRICE_PER_GROUP;
        }
        return $total;
    }

    /**
     * Creates a booking. Everything happens in ONE transaction:
     *   1. lock the trip row (two people can't take the last places at the same moment);
     *   2. check the date and the free places;
     *   3. save the booking and its first status;
     *   4. remember the phone in the profile.
     * If any step fails, nothing is saved.
     *
     * $request: adventureId, date (DateTimeImmutable), people, gear, pickup, phone, notes
     */
    public function createBooking(array $user, array $request): array
    {
        return Database::transaction(function () use ($user, $request): array {
            $adventure = $this->adventures->lockForBooking($request['adventureId'])
                ?? throw HttpException::notFound("This trip doesn't exist any more");

            $this->assertValidTripDate($request['date'], $adventure['months']);
            $tripDate = $request['date']->format('Y-m-d');
            $this->assertEnoughPlaces($adventure, $tripDate, $request['people']);

            $bookingId = $this->bookings->create([
                'userId' => $user['id'],
                'adventureId' => $adventure['id'],
                'title' => $adventure['title'],
                'date' => $tripDate,
                'people' => $request['people'],
                'gear' => $request['gear'],
                'pickup' => $request['pickup'],
                'phone' => $request['phone'],
                'notes' => $request['notes'],
                'pricePerPerson' => $adventure['price'],
                'total' => self::calculateTotal($adventure['price'], $request['people'], $request['gear'], $request['pickup']),
            ]);
            $this->bookings->addStatusHistory($bookingId, null, 'Pending', $user['id']);
            $this->users->savePhoneIfEmpty($user['id'], $request['phone']);

            return $this->bookings->findById($bookingId);
        });
    }

    /** Free places of a trip on a date — the booking form asks for it while you choose. */
    public function findAvailability(int $adventureId, DateTimeImmutable $date): array
    {
        $adventure = $this->adventures->findById($adventureId) ?? throw HttpException::notFound('Adventure not found');
        $tripDate = $date->format('Y-m-d');
        $booked = $this->bookings->countBookedPeople($adventureId, $tripDate);

        return [
            'date' => $tripDate,
            'runsThatMonth' => in_array((int) $date->format('n'), $adventure['months'], true),
            'groupMax' => $adventure['groupMax'],
            'booked' => $booked,
            'placesLeft' => max(0, $adventure['groupMax'] - $booked),
        ];
    }

    /** A customer cancels their own booking. Someone else's booking looks like a missing one (404). */
    public function cancelByCustomer(array $user, int $bookingId): array
    {
        return Database::transaction(function () use ($user, $bookingId): array {
            $booking = $this->bookings->lockById($bookingId);
            if ($booking === null || $booking['userId'] !== $user['id']) {
                throw HttpException::notFound('Booking not found');
            }

            $this->assertCustomerCanCancel($booking);
            $this->saveStatusChange($booking, 'Cancelled', $user['id']);
            return $this->bookings->findById($bookingId);
        });
    }

    /** The admin moves a booking to another status (confirm, complete, cancel). */
    public function changeStatus(array $admin, int $bookingId, string $newStatus): array
    {
        return Database::transaction(function () use ($admin, $bookingId, $newStatus): array {
            $booking = $this->bookings->lockById($bookingId) ?? throw HttpException::notFound('Booking not found');

            $this->assertStatusChangeAllowed($booking, $newStatus);
            $this->saveStatusChange($booking, $newStatus, $admin['id']);
            return $this->bookings->findById($bookingId);
        });
    }

    /**
     * A booking the user is allowed to see: their own, or any booking for an admin.
     * Someone else's booking looks exactly like a missing one (404), so ids can't be probed.
     */
    public function findVisibleBooking(array $user, int $bookingId): array
    {
        $booking = $this->bookings->findById($bookingId);
        $isAllowed = $booking !== null && ($booking['userId'] === $user['id'] || $user['role'] === 'admin');

        if (!$isAllowed) {
            throw HttpException::notFound('Booking not found');
        }
        return $booking + ['history' => $this->bookings->findStatusHistory($bookingId)];
    }

    /* ---------- rules ---------- */

    private function assertValidTripDate(DateTimeImmutable $date, array $seasonMonths): void
    {
        $today = new DateTimeImmutable('today');

        if ($date <= $today) {
            throw HttpException::badRequest('The date has to be in the future — the earliest is tomorrow', 'date');
        }
        if ($date > $today->modify('+1 year')) {
            throw HttpException::badRequest('We only take bookings up to one year ahead', 'date');
        }
        if (!in_array((int) $date->format('n'), $seasonMonths, true)) {
            throw HttpException::badRequest("This trip doesn't run in " . $date->format('F'), 'date');
        }
    }

    private function assertEnoughPlaces(array $adventure, string $tripDate, int $people): void
    {
        $placesLeft = $adventure['groupMax'] - $this->bookings->countBookedPeople($adventure['id'], $tripDate);

        if ($placesLeft <= 0) {
            throw HttpException::conflict('This date is fully booked. Please choose another day.', 'date');
        }
        if ($people > $placesLeft) {
            throw HttpException::conflict("Only $placesLeft " . ($placesLeft === 1 ? 'place is' : 'places are') . ' left on this date', 'people');
        }
    }

    private function assertCustomerCanCancel(array $booking): void
    {
        $isActive = in_array($booking['status'], ['Pending', 'Confirmed'], true);
        $lastCancellationDay = new DateTimeImmutable('today +' . self::FREE_CANCELLATION_DAYS . ' days');

        if (!$isActive) {
            throw HttpException::badRequest("A {$booking['status']} booking can't be cancelled");
        }
        if (new DateTimeImmutable($booking['date']) < $lastCancellationDay) {
            throw HttpException::badRequest('Bookings can be cancelled online up to 48 hours before the trip. Please call the guide.');
        }
    }

    private function assertStatusChangeAllowed(array $booking, string $newStatus): void
    {
        $allowed = self::ALLOWED_STATUS_CHANGES[$booking['status']];

        if (!in_array($newStatus, $allowed, true)) {
            throw HttpException::badRequest("A {$booking['status']} booking can't become $newStatus");
        }
        if ($newStatus === 'Completed' && new DateTimeImmutable($booking['date']) > new DateTimeImmutable('today')) {
            throw HttpException::badRequest("The trip hasn't happened yet, so it can't be completed");
        }
    }

    private function saveStatusChange(array $booking, string $newStatus, int $changedBy): void
    {
        $this->bookings->updateStatus($booking['id'], $newStatus);
        $this->bookings->addStatusHistory($booking['id'], $booking['status'], $newStatus, $changedBy);
    }
}
