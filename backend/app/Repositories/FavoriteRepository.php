<?php
/**
 * SQL for "favorites" — the trips a user saved for later
 * (a many-to-many link between users and adventures).
 */

declare(strict_types=1);

final class FavoriteRepository extends Repository
{
    /** Saving twice is not an error: ON CONFLICT DO NOTHING simply skips the duplicate. */
    public function add(int $userId, int $adventureId): void
    {
        $this->execute(
            'INSERT INTO favorites (user_id, adventure_id) VALUES (:userId, :adventureId) ON CONFLICT DO NOTHING',
            ['userId' => $userId, 'adventureId' => $adventureId]
        );
    }

    public function remove(int $userId, int $adventureId): void
    {
        $this->execute(
            'DELETE FROM favorites WHERE user_id = :userId AND adventure_id = :adventureId',
            ['userId' => $userId, 'adventureId' => $adventureId]
        );
    }

    public function isFavorite(int $userId, int $adventureId): bool
    {
        return $this->fetchValue(
            'SELECT EXISTS (SELECT 1 FROM favorites WHERE user_id = :userId AND adventure_id = :adventureId)',
            ['userId' => $userId, 'adventureId' => $adventureId]
        );
    }

    /** The saved trips of a user, newest first (JOIN of 3 tables). */
    public function findAdventuresOfUser(int $userId): array
    {
        $rows = $this->fetchAll(
            'SELECT a.id, a.title, a.image, a.price, a.days, r.name AS region, f.created_at AS saved_at
             FROM favorites f
             JOIN adventures a ON a.id = f.adventure_id
             JOIN regions r    ON r.id = a.region_id
             WHERE f.user_id = :userId
             ORDER BY f.created_at DESC',
            ['userId' => $userId]
        );

        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'image' => $row['image'],
            'price' => (int) $row['price'],
            'days' => (int) $row['days'],
            'region' => $row['region'],
            'savedAt' => self::toIsoDateTime($row['saved_at']),
        ], $rows);
    }
}
