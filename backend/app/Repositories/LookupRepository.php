<?php
/**
 * SQL for the lookup tables "categories" and "regions"
 * (the lists for the filters and the admin form come from the database).
 */

declare(strict_types=1);

final class LookupRepository extends Repository
{
    /**
     * Every category with the number of its adventures.
     * LEFT JOIN + COUNT: a category without adventures is listed with 0.
     */
    public function findCategoriesWithCounts(): array
    {
        $rows = $this->fetchAll(
            'SELECT c.code, c.name, c.description, COUNT(a.id) AS adventures_count
             FROM categories c
             LEFT JOIN adventures a ON a.category_id = c.id
             GROUP BY c.id
             ORDER BY c.id'
        );

        return array_map(fn (array $row): array => [
            'code' => $row['code'],
            'name' => $row['name'],
            'description' => $row['description'],
            'count' => (int) $row['adventures_count'],
        ], $rows);
    }

    public function findRegions(): array
    {
        $rows = $this->fetchAll('SELECT id, name FROM regions ORDER BY name');
        return array_map(fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']], $rows);
    }

    public function findCategoryCodes(): array
    {
        return array_column($this->fetchAll('SELECT code FROM categories ORDER BY id'), 'code');
    }

    public function findCategoryIdByCode(string $code): ?int
    {
        $id = $this->fetchValue('SELECT id FROM categories WHERE code = :code', ['code' => $code]);
        return $id === false ? null : (int) $id;
    }

    public function regionExists(int $id): bool
    {
        return $this->fetchValue('SELECT EXISTS (SELECT 1 FROM regions WHERE id = :id)', ['id' => $id]);
    }
}
