<?php
/**
 * SQL for "reviews". The rule "only after a completed trip" is in ReviewService.
 */

declare(strict_types=1);

final class ReviewRepository extends Repository
{
    /** Only the first name and the first letter of the last name are shown: "Dana A." */
    private const SELECT_REVIEWS = <<<'SQL'
        SELECT rv.id, rv.user_id, rv.adventure_id, rv.rating, rv.comment, rv.created_at, rv.updated_at,
               u.first_name || ' ' || left(u.last_name, 1) || '.' AS author_name,
               u.photo                                            AS author_photo
        FROM reviews rv
        JOIN users u ON u.id = rv.user_id
        SQL;

    public function findByAdventure(int $adventureId): array
    {
        $rows = $this->fetchAll(
            self::SELECT_REVIEWS . ' WHERE rv.adventure_id = :adventureId ORDER BY rv.created_at DESC',
            ['adventureId' => $adventureId]
        );
        return array_map(self::toReview(...), $rows);
    }

    public function findById(int $id): ?array
    {
        $row = $this->fetchOne(self::SELECT_REVIEWS . ' WHERE rv.id = :id', ['id' => $id]);
        return $row === null ? null : self::toReview($row);
    }

    public function findByUserAndAdventure(int $userId, int $adventureId): ?array
    {
        $row = $this->fetchOne(
            self::SELECT_REVIEWS . ' WHERE rv.user_id = :userId AND rv.adventure_id = :adventureId',
            ['userId' => $userId, 'adventureId' => $adventureId]
        );
        return $row === null ? null : self::toReview($row);
    }

    /**
     * Average, number of reviews and how many gave each number of stars.
     * COUNT(*) FILTER (WHERE ...) counts only the rows that match the condition.
     */
    public function findSummary(int $adventureId): array
    {
        $row = $this->fetchOne(
            'SELECT ROUND(AVG(rating), 1)               AS average,
                    COUNT(*)                            AS total,
                    COUNT(*) FILTER (WHERE rating = 5)  AS stars_5,
                    COUNT(*) FILTER (WHERE rating = 4)  AS stars_4,
                    COUNT(*) FILTER (WHERE rating = 3)  AS stars_3,
                    COUNT(*) FILTER (WHERE rating = 2)  AS stars_2,
                    COUNT(*) FILTER (WHERE rating = 1)  AS stars_1
             FROM reviews
             WHERE adventure_id = :adventureId',
            ['adventureId' => $adventureId]
        );

        return [
            'average' => $row['average'] === null ? null : (float) $row['average'],
            'total' => (int) $row['total'],
            'byStars' => [
                5 => (int) $row['stars_5'],
                4 => (int) $row['stars_4'],
                3 => (int) $row['stars_3'],
                2 => (int) $row['stars_2'],
                1 => (int) $row['stars_1'],
            ],
        ];
    }

    public function create(int $userId, int $adventureId, int $rating, string $comment): int
    {
        return $this->insertAndReturnId(
            'INSERT INTO reviews (user_id, adventure_id, rating, comment)
             VALUES (:userId, :adventureId, :rating, :comment)
             RETURNING id',
            ['userId' => $userId, 'adventureId' => $adventureId, 'rating' => $rating, 'comment' => $comment]
        );
    }

    public function update(int $id, int $rating, string $comment): void
    {
        $this->execute(
            'UPDATE reviews SET rating = :rating, comment = :comment, updated_at = now() WHERE id = :id',
            ['id' => $id, 'rating' => $rating, 'comment' => $comment]
        );
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM reviews WHERE id = :id', ['id' => $id]);
    }

    private static function toReview(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'userId' => (int) $row['user_id'],
            'adventureId' => (int) $row['adventure_id'],
            'rating' => (int) $row['rating'],
            'comment' => $row['comment'],
            'createdAt' => self::toIsoDateTime($row['created_at']),
            'updatedAt' => self::toIsoDateTime($row['updated_at']),
            'authorName' => $row['author_name'],
            'authorPhoto' => $row['author_photo'],
        ];
    }
}
