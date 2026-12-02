<?php
/**
 * SQL for "bookings" and "booking_status_history".
 * The business rules (price, free places, allowed status changes) are in BookingService.
 */

declare(strict_types=1);

final class BookingRepository extends Repository
{
    /** Bookings with the customer's name (JOIN users) and "did they review this trip?" (subquery). */
    private const SELECT_BOOKINGS = <<<'SQL'
        SELECT b.id, b.user_id, b.adventure_id, b.title, b.trip_date, b.people, b.gear, b.pickup,
               b.phone, b.notes, b.price_per_person, b.total, b.status, b.created_at,
               u.first_name || ' ' || u.last_name AS customer_name,
               u.email                            AS customer_email,
               EXISTS (SELECT 1 FROM reviews r
                        WHERE r.user_id = b.user_id AND r.adventure_id = b.adventure_id) AS has_review
        FROM bookings b
        JOIN users u ON u.id = b.user_id
        SQL;

    /* ---------- reading ---------- */

    public function findById(int $id): ?array
    {
        $row = $this->fetchOne(self::SELECT_BOOKINGS . ' WHERE b.id = :id', ['id' => $id]);
        return $row === null ? null : self::toBooking($row);
    }

    public function findByUser(int $userId): array
    {
        $rows = $this->fetchAll(
            self::SELECT_BOOKINGS . ' WHERE b.user_id = :userId ORDER BY b.trip_date DESC, b.id DESC',
            ['userId' => $userId]
        );
        return array_map(self::toBooking(...), $rows);
    }

    /**
     * Admin list with two optional filters: status and a search text
     * (booking number, trip title, customer name or email).
     */
    public function findForAdmin(string $status = '', string $search = ''): array
    {
        $rows = $this->fetchAll(
            self::SELECT_BOOKINGS . "
             WHERE (:status = '' OR b.status = :statusValue)
               AND concat_ws(' ', b.id, b.title, u.first_name, u.last_name, u.email) ILIKE :pattern
             ORDER BY b.created_at DESC",
            ['status' => $status, 'statusValue' => $status, 'pattern' => self::containsPattern($search)]
        );
        return array_map(self::toBooking(...), $rows);
    }

    public function findLatest(int $limit): array
    {
        $rows = $this->fetchAll(self::SELECT_BOOKINGS . ' ORDER BY b.created_at DESC LIMIT :limit', ['limit' => $limit]);
        return array_map(self::toBooking(...), $rows);
    }

    /** How many places of this trip on this date are already taken (active bookings only). */
    public function countBookedPeople(int $adventureId, string $tripDate): int
    {
        return (int) $this->fetchValue(
            "SELECT COALESCE(SUM(people), 0)
             FROM bookings
             WHERE adventure_id = :adventureId
               AND trip_date = CAST(:tripDate AS date)
               AND status IN ('Pending', 'Confirmed')",
            ['adventureId' => $adventureId, 'tripDate' => $tripDate]
        );
    }

    /** Did the user really go on this trip? Only then may they write a review. */
    public function hasCompletedTrip(int $userId, int $adventureId): bool
    {
        return $this->fetchValue(
            "SELECT EXISTS (SELECT 1 FROM bookings
                            WHERE user_id = :userId AND adventure_id = :adventureId AND status = 'Completed')",
            ['userId' => $userId, 'adventureId' => $adventureId]
        );
    }

    /** Reads the booking AND locks its row until the transaction ends (SELECT ... FOR UPDATE). */
    public function lockById(int $id): ?array
    {
        $row = $this->fetchOne('SELECT id, user_id, status, trip_date FROM bookings WHERE id = :id FOR UPDATE', ['id' => $id]);
        if ($row === null) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'userId' => (int) $row['user_id'],
            'status' => $row['status'],
            'date' => $row['trip_date'],
        ];
    }

    /** Every status change of a booking, oldest first, with who made it. */
    public function findStatusHistory(int $bookingId): array
    {
        $rows = $this->fetchAll(
            "SELECT h.old_status, h.new_status, h.changed_at,
                    COALESCE(u.first_name || ' ' || u.last_name, 'deleted user') AS changed_by_name,
                    u.role                                                         AS changed_by_role
             FROM booking_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.booking_id = :bookingId
             ORDER BY h.changed_at, h.id",
            ['bookingId' => $bookingId]
        );

        return array_map(fn (array $row): array => [
            'oldStatus' => $row['old_status'],
            'newStatus' => $row['new_status'],
            'changedAt' => self::toIsoDateTime($row['changed_at']),
            'changedBy' => $row['changed_by_name'],
            'changedByRole' => $row['changed_by_role'],
        ], $rows);
    }

    /* ---------- changing (BookingService wraps these in transactions) ---------- */

    public function create(array $booking): int
    {
        return $this->insertAndReturnId(
            'INSERT INTO bookings (user_id, adventure_id, title, trip_date, people, gear, pickup,
                                   phone, notes, price_per_person, total)
             VALUES (:userId, :adventureId, :title, :tripDate, :people, :gear, :pickup,
                     :phone, :notes, :pricePerPerson, :total)
             RETURNING id',
            [
                'userId' => $booking['userId'],
                'adventureId' => $booking['adventureId'],
                'title' => $booking['title'],
                'tripDate' => $booking['date'],
                'people' => $booking['people'],
                'gear' => $booking['gear'],
                'pickup' => $booking['pickup'],
                'phone' => $booking['phone'],
                'notes' => $booking['notes'],
                'pricePerPerson' => $booking['pricePerPerson'],
                'total' => $booking['total'],
            ]
        );
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->execute('UPDATE bookings SET status = :status, updated_at = now() WHERE id = :id', ['id' => $id, 'status' => $status]);
    }

    public function addStatusHistory(int $bookingId, ?string $oldStatus, string $newStatus, int $changedBy): void
    {
        $this->execute(
            'INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by)
             VALUES (:bookingId, :oldStatus, :newStatus, :changedBy)',
            ['bookingId' => $bookingId, 'oldStatus' => $oldStatus, 'newStatus' => $newStatus, 'changedBy' => $changedBy]
        );
    }

    /** Table row (snake_case) → object for the website (camelCase). */
    private static function toBooking(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'userId' => (int) $row['user_id'],
            'adventureId' => $row['adventure_id'] === null ? null : (int) $row['adventure_id'],
            'title' => $row['title'],
            'date' => $row['trip_date'],
            'people' => (int) $row['people'],
            'gear' => (bool) $row['gear'],
            'pickup' => (bool) $row['pickup'],
            'phone' => $row['phone'],
            'notes' => $row['notes'],
            'pricePerPerson' => (int) $row['price_per_person'],
            'total' => (int) $row['total'],
            'status' => $row['status'],
            'createdAt' => self::toIsoDateTime($row['created_at']),
            'customerName' => $row['customer_name'],
            'customerEmail' => $row['customer_email'],
            'hasReview' => (bool) $row['has_review'],
        ];
    }
}
