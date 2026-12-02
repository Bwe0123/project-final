<?php
/**
 * SQL for adventures and their child tables
 * (adventure_months, adventure_group_types, adventure_includes).
 *
 * One adventure for the website is built from 7 tables:
 *   adventures + regions + categories   (JOIN — every adventure has both)
 *   + reviews                           (LEFT JOIN — a new trip has no reviews yet)
 *   + months, group types, includes     (subqueries that collect a JSON list)
 */

declare(strict_types=1);

final class AdventureRepository extends Repository
{
    private const SELECT_ADVENTURES = <<<'SQL'
        SELECT a.id, a.title, a.location, a.difficulty, a.days, a.price, a.group_max,
               a.image, a.short_description, a.description,
               r.id   AS region_id,
               r.name AS region_name,
               c.code AS category_code,
               c.name AS category_name,
               ROUND(AVG(rv.rating), 1) AS rating,
               COUNT(rv.id)             AS reviews_count,
               (SELECT COUNT(*) FROM bookings b
                 WHERE b.adventure_id = a.id AND b.status <> 'Cancelled')            AS bookings_count,
               (SELECT json_agg(m.month ORDER BY m.month)
                  FROM adventure_months m WHERE m.adventure_id = a.id)               AS months,
               (SELECT json_agg(g.group_type
                                ORDER BY array_position(ARRAY['solo', 'couple', 'friends', 'family']::varchar[], g.group_type))
                  FROM adventure_group_types g WHERE g.adventure_id = a.id)          AS group_types,
               (SELECT json_agg(i.item ORDER BY i.position)
                  FROM adventure_includes i WHERE i.adventure_id = a.id)             AS includes
        FROM adventures a
        JOIN regions r       ON r.id = a.region_id
        JOIN categories c    ON c.id = a.category_id
        LEFT JOIN reviews rv ON rv.adventure_id = a.id
        SQL;

    private const GROUP_BY = 'GROUP BY a.id, r.id, c.id';

    /** Only these ORDER BY parts can be used — the sort name from the browser picks one of them. */
    private const SORT_ORDERS = [
        'rating' => 'rating DESC NULLS LAST, reviews_count DESC, a.id',
        'price-asc' => 'a.price ASC, a.id',
        'price-desc' => 'a.price DESC, a.id',
        'days' => 'a.days ASC, a.price ASC',
        'popular' => 'bookings_count DESC, a.id',
        'newest' => 'a.created_at DESC, a.id DESC',
    ];

    /* ---------- reading ---------- */

    public function findAll(): array
    {
        $rows = $this->fetchAll(self::SELECT_ADVENTURES . ' ' . self::GROUP_BY . ' ORDER BY a.id');
        return array_map(self::toAdventure(...), $rows);
    }

    public function findById(int $id): ?array
    {
        $row = $this->fetchOne(self::SELECT_ADVENTURES . ' WHERE a.id = :id ' . self::GROUP_BY, ['id' => $id]);
        return $row === null ? null : self::toAdventure($row);
    }

    public function exists(int $id): bool
    {
        return $this->fetchValue('SELECT EXISTS (SELECT 1 FROM adventures WHERE id = :id)', ['id' => $id]);
    }

    /**
     * Catalog search with filters, sorting and pagination.
     * Returns one page of adventures and the total number of matches.
     */
    public function search(AdventureSearch $search): array
    {
        [$where, $params] = $this->buildSearchConditions($search);

        $total = (int) $this->fetchValue(
            "SELECT COUNT(*)
             FROM adventures a
             JOIN regions r    ON r.id = a.region_id
             JOIN categories c ON c.id = a.category_id
             $where",
            $params
        );

        $rows = $this->fetchAll(
            self::SELECT_ADVENTURES . " $where " . self::GROUP_BY
            . ' ORDER BY ' . self::SORT_ORDERS[$search->sort]
            . ' LIMIT :limit OFFSET :offset',
            $params + ['limit' => $search->perPage, 'offset' => $search->offset()]
        );

        return ['items' => array_map(self::toAdventure(...), $rows), 'total' => $total];
    }

    /** Best rated first — the "Popular this season" block on the home page. */
    public function findPopular(int $limit): array
    {
        $rows = $this->fetchAll(
            self::SELECT_ADVENTURES . ' ' . self::GROUP_BY . ' ORDER BY ' . self::SORT_ORDERS['rating'] . ' LIMIT :limit',
            ['limit' => $limit]
        );
        return array_map(self::toAdventure(...), $rows);
    }

    /** Trips of the same activity first, then the best rated ones. */
    public function findSimilar(array $adventure, int $limit): array
    {
        $rows = $this->fetchAll(
            self::SELECT_ADVENTURES . ' WHERE a.id <> :id ' . self::GROUP_BY . '
             ORDER BY (c.code = :category) DESC, rating DESC NULLS LAST, a.id
             LIMIT :limit',
            ['id' => $adventure['id'], 'category' => $adventure['category'], 'limit' => $limit]
        );
        return array_map(self::toAdventure(...), $rows);
    }

    /** Numbers for the home page: how many trips, the cheapest price. */
    public function findCatalogNumbers(): array
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS trips, MIN(price) AS cheapest, MAX(days) AS longest FROM adventures');
        return [
            'trips' => (int) $row['trips'],
            'cheapest' => (int) ($row['cheapest'] ?? 0),
            'longest' => (int) ($row['longest'] ?? 0),
        ];
    }

    /**
     * Reads the trip AND locks its row until the transaction ends (SELECT ... FOR UPDATE).
     * Two people booking the last places at the same moment are handled one after another.
     */
    public function lockForBooking(int $id): ?array
    {
        $row = $this->fetchOne('SELECT id, title, price, group_max FROM adventures WHERE id = :id FOR UPDATE', ['id' => $id]);
        if ($row === null) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'price' => (int) $row['price'],
            'groupMax' => (int) $row['group_max'],
            'months' => $this->findMonths($id),
        ];
    }

    public function findMonths(int $adventureId): array
    {
        $rows = $this->fetchAll('SELECT month FROM adventure_months WHERE adventure_id = :id ORDER BY month', ['id' => $adventureId]);
        return array_map('intval', array_column($rows, 'month'));
    }

    /* ---------- changing (the admin form; AdventureService wraps these in a transaction) ---------- */

    public function create(array $adventure): int
    {
        return $this->insertAndReturnId(
            'INSERT INTO adventures (title, location, region_id, category_id, difficulty, days, price,
                                     group_max, image, short_description, description)
             VALUES (:title, :location, :regionId, :categoryId, :difficulty, :days, :price,
                     :groupMax, :image, :short, :description)
             RETURNING id',
            self::columnValues($adventure)
        );
    }

    /** Returns false if there is no adventure with this id. */
    public function update(int $id, array $adventure): bool
    {
        $changedRows = $this->execute(
            'UPDATE adventures
             SET title = :title, location = :location, region_id = :regionId, category_id = :categoryId,
                 difficulty = :difficulty, days = :days, price = :price, group_max = :groupMax,
                 image = :image, short_description = :short, description = :description,
                 updated_at = now()
             WHERE id = :id',
            self::columnValues($adventure) + ['id' => $id]
        );
        return $changedRows > 0;
    }

    /** Months, group types and "what's included" are deleted with it (ON DELETE CASCADE). */
    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM adventures WHERE id = :id', ['id' => $id]) > 0;
    }

    public function replaceMonths(int $adventureId, array $months): void
    {
        $this->execute('DELETE FROM adventure_months WHERE adventure_id = :id', ['id' => $adventureId]);
        foreach ($months as $month) {
            $this->execute(
                'INSERT INTO adventure_months (adventure_id, month) VALUES (:id, :month)',
                ['id' => $adventureId, 'month' => $month]
            );
        }
    }

    public function replaceGroupTypes(int $adventureId, array $groupTypes): void
    {
        $this->execute('DELETE FROM adventure_group_types WHERE adventure_id = :id', ['id' => $adventureId]);
        foreach ($groupTypes as $groupType) {
            $this->execute(
                'INSERT INTO adventure_group_types (adventure_id, group_type) VALUES (:id, :groupType)',
                ['id' => $adventureId, 'groupType' => $groupType]
            );
        }
    }

    public function replaceIncludes(int $adventureId, array $items): void
    {
        $this->execute('DELETE FROM adventure_includes WHERE adventure_id = :id', ['id' => $adventureId]);
        foreach (array_values($items) as $index => $item) {
            $this->execute(
                'INSERT INTO adventure_includes (adventure_id, position, item) VALUES (:id, :position, :item)',
                ['id' => $adventureId, 'position' => $index + 1, 'item' => $item]
            );
        }
    }

    /* ---------- helpers ---------- */

    /**
     * Turns the filters into "WHERE ... AND ..." with placeholders.
     * The user's text is never glued into the SQL — it goes in as a parameter.
     */
    private function buildSearchConditions(AdventureSearch $search): array
    {
        $conditions = [];
        $params = [];

        if ($search->text !== '') {
            $conditions[] = "concat_ws(' ', a.title, a.location, r.name, c.name, a.short_description) ILIKE :text";
            $params['text'] = self::containsPattern($search->text);
        }
        if ($search->category !== '') {
            $conditions[] = 'c.code = :category';
            $params['category'] = $search->category;
        }
        if ($search->difficulty !== '') {
            $conditions[] = 'a.difficulty = :difficulty';
            $params['difficulty'] = $search->difficulty;
        }
        if ($search->maxPrice > 0) {
            $conditions[] = 'a.price <= :maxPrice';
            $params['maxPrice'] = $search->maxPrice;
        }
        if ($search->month > 0) {
            $conditions[] = 'EXISTS (SELECT 1 FROM adventure_months m WHERE m.adventure_id = a.id AND m.month = :month)';
            $params['month'] = $search->month;
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        return [$where, $params];
    }

    /** The values of the adventures table columns, from a checked admin form. */
    private static function columnValues(array $adventure): array
    {
        return [
            'title' => $adventure['title'],
            'location' => $adventure['location'],
            'regionId' => $adventure['regionId'],
            'categoryId' => $adventure['categoryId'],
            'difficulty' => $adventure['difficulty'],
            'days' => $adventure['days'],
            'price' => $adventure['price'],
            'groupMax' => $adventure['groupMax'],
            'image' => $adventure['image'],
            'short' => $adventure['short'],
            'description' => $adventure['description'],
        ];
    }

    /** Table row (snake_case) → object for the website (camelCase). */
    private static function toAdventure(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'location' => $row['location'],
            'regionId' => (int) $row['region_id'],
            'region' => $row['region_name'],
            'category' => $row['category_code'],
            'categoryName' => $row['category_name'],
            'difficulty' => $row['difficulty'],
            'days' => (int) $row['days'],
            'price' => (int) $row['price'],
            'groupMax' => (int) $row['group_max'],
            'months' => self::decodeJsonList($row['months']),
            'groupTypes' => self::decodeJsonList($row['group_types']),
            'includes' => self::decodeJsonList($row['includes']),
            'rating' => $row['rating'] === null ? null : (float) $row['rating'],
            'reviewsCount' => (int) $row['reviews_count'],
            'bookingsCount' => (int) $row['bookings_count'],
            'image' => $row['image'],
            'short' => $row['short_description'],
            'description' => $row['description'],
        ];
    }
}
