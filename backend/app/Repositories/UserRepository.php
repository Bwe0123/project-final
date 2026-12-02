<?php
/**
 * SQL for the "users" table.
 *
 * The password hash is selected by ONE method only (findByEmailWithPasswordHash,
 * used for logging in), so it can never end up in a JSON answer by accident.
 */

declare(strict_types=1);

final class UserRepository extends Repository
{
    private const PUBLIC_COLUMNS = 'id, first_name, last_name, email, phone, birth_date, photo, role, preferences, created_at';

    public function findById(int $id): ?array
    {
        $row = $this->fetchOne('SELECT ' . self::PUBLIC_COLUMNS . ' FROM users WHERE id = :id', ['id' => $id]);
        return $row === null ? null : self::toUser($row);
    }

    /** Email in any letter case. */
    public function findByEmail(string $email): ?array
    {
        $row = $this->fetchOne('SELECT ' . self::PUBLIC_COLUMNS . ' FROM users WHERE lower(email) = lower(:email)', ['email' => $email]);
        return $row === null ? null : self::toUser($row);
    }

    /** Only for logging in. */
    public function findByEmailWithPasswordHash(string $email): ?array
    {
        $row = $this->fetchOne(
            'SELECT ' . self::PUBLIC_COLUMNS . ', password_hash FROM users WHERE lower(email) = lower(:email)',
            ['email' => $email]
        );
        return $row === null ? null : self::toUser($row) + ['passwordHash' => $row['password_hash']];
    }

    /** $exceptUserId: when a user edits the profile, their own email doesn't count as "taken". */
    public function isEmailTaken(string $email, int $exceptUserId = 0): bool
    {
        return $this->fetchValue(
            'SELECT EXISTS (SELECT 1 FROM users WHERE lower(email) = lower(:email) AND id <> :exceptUserId)',
            ['email' => $email, 'exceptUserId' => $exceptUserId]
        );
    }

    public function create(array $user): int
    {
        return $this->insertAndReturnId(
            'INSERT INTO users (first_name, last_name, email, password_hash, phone, birth_date, photo)
             VALUES (:firstName, :lastName, :email, :passwordHash, :phone, :birthDate, :photo)
             RETURNING id',
            [
                'firstName' => $user['firstName'],
                'lastName' => $user['lastName'],
                'email' => $user['email'],
                'passwordHash' => $user['passwordHash'],
                'phone' => $user['phone'],
                'birthDate' => $user['birthDate'],
                'photo' => $user['photo'],
            ]
        );
    }

    public function updateProfile(int $id, array $profile): void
    {
        $this->execute(
            'UPDATE users
             SET first_name = :firstName, last_name = :lastName, email = :email,
                 phone = :phone, birth_date = :birthDate, photo = :photo
             WHERE id = :id',
            [
                'id' => $id,
                'firstName' => $profile['firstName'],
                'lastName' => $profile['lastName'],
                'email' => $profile['email'],
                'phone' => $profile['phone'],
                'birthDate' => $profile['birthDate'],
                'photo' => $profile['photo'],
            ]
        );
    }

    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $this->execute('UPDATE users SET password_hash = :hash WHERE id = :id', ['id' => $id, 'hash' => $passwordHash]);
    }

    /** Remembers the phone from the first booking, but never overwrites one the user typed. */
    public function savePhoneIfEmpty(int $id, string $phone): void
    {
        $this->execute("UPDATE users SET phone = :phone WHERE id = :id AND phone = ''", ['id' => $id, 'phone' => $phone]);
    }

    public function savePreferences(int $id, array $preferences): void
    {
        $this->execute(
            'UPDATE users SET preferences = CAST(:preferences AS jsonb) WHERE id = :id',
            ['id' => $id, 'preferences' => json_encode($preferences, JSON_THROW_ON_ERROR)]
        );
    }

    /**
     * Admin list: every user with booking statistics.
     * LEFT JOIN keeps users without bookings (their count is 0).
     */
    public function findAllWithBookingStats(string $search = ''): array
    {
        $rows = $this->fetchAll(
            "SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.photo, u.role, u.created_at,
                    COUNT(b.id)                                                               AS bookings_count,
                    COALESCE(SUM(b.total) FILTER (WHERE b.status IN ('Confirmed', 'Completed')), 0) AS total_spent,
                    MAX(b.trip_date)                                                          AS last_trip_date
             FROM users u
             LEFT JOIN bookings b ON b.user_id = u.id
             WHERE concat_ws(' ', u.first_name, u.last_name, u.email) ILIKE :pattern
             GROUP BY u.id
             ORDER BY u.id",
            ['pattern' => self::containsPattern($search)]
        );

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'firstName' => $row['first_name'],
            'lastName' => $row['last_name'],
            'email' => $row['email'],
            'phone' => $row['phone'],
            'photo' => $row['photo'],
            'role' => $row['role'],
            'createdAt' => self::toIsoDateTime($row['created_at']),
            'bookingsCount' => (int) $row['bookings_count'],
            'totalSpent' => (int) $row['total_spent'],
            'lastTripDate' => $row['last_trip_date'],
        ], $rows);
    }

    public function updateRole(int $id, string $role): bool
    {
        return $this->execute('UPDATE users SET role = :role WHERE id = :id', ['id' => $id, 'role' => $role]) > 0;
    }

    /** Bookings, reviews and favorites of the user are deleted too (ON DELETE CASCADE). */
    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM users WHERE id = :id', ['id' => $id]) > 0;
    }

    /** Table row (snake_case) → object for the website (camelCase). */
    private static function toUser(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'firstName' => $row['first_name'],
            'lastName' => $row['last_name'],
            'email' => $row['email'],
            'phone' => $row['phone'],
            'birthDate' => $row['birth_date'] ?? '',
            'photo' => $row['photo'],
            'role' => $row['role'],
            'preferences' => $row['preferences'] === null ? null : json_decode($row['preferences'], true),
            'createdAt' => self::toIsoDateTime($row['created_at']),
        ];
    }
}
