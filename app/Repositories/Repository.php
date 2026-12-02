<?php
/**
 * Base class of all repositories.
 *
 * Pattern: REPOSITORY — all SQL of the project lives in app/Repositories.
 * Controllers and services never write SQL; they call methods with clear
 * names like $bookings->findByUser($userId).
 *
 * Every query is a PREPARED STATEMENT: the SQL has placeholders (:email) and the
 * values are sent separately. A value can never become part of the SQL code,
 * so SQL injection is impossible:
 *
 *     $this->fetchOne('SELECT * FROM users WHERE id = :id', ['id' => $id]);
 */

declare(strict_types=1);

abstract class Repository
{
    /** All rows: [['id' => 1, ...], ['id' => 2, ...]] */
    protected function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** One row, or null when nothing was found. */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** The first column of the first row, e.g. the result of SELECT COUNT(*). */
    protected function fetchValue(string $sql, array $params = []): mixed
    {
        return $this->run($sql, $params)->fetchColumn();
    }

    /** For INSERT / UPDATE / DELETE. Returns how many rows were changed. */
    protected function execute(string $sql, array $params = []): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    /** For "INSERT ... RETURNING id". Returns the id of the new row. */
    protected function insertAndReturnId(string $sql, array $params): int
    {
        return (int) $this->fetchValue($sql, $params);
    }

    /** '[5, 6, 7]' from json_agg() → [5, 6, 7]; NULL (no rows) → []. */
    protected static function decodeJsonList(?string $json): array
    {
        return $json === null ? [] : json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    /** '2026-02-03 18:24:00+05' → '2026-02-03T18:24:00+05:00', a format JavaScript understands. */
    protected static function toIsoDateTime(?string $timestamp): ?string
    {
        return $timestamp === null ? null : (new DateTimeImmutable($timestamp))->format(DATE_ATOM);
    }

    /** Text for ILIKE: % and _ typed by the user are searched literally, not as wildcards. */
    protected static function containsPattern(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }

    private function run(string $sql, array $params): PDOStatement
    {
        $statement = Database::connection()->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, self::pdoType($value));
        }
        $statement->execute();
        return $statement;
    }

    /** Tells PostgreSQL the type of each value (true must arrive as a boolean, not as "1"). */
    private static function pdoType(mixed $value): int
    {
        return match (true) {
            is_bool($value) => PDO::PARAM_BOOL,
            is_int($value) => PDO::PARAM_INT,
            $value === null => PDO::PARAM_NULL,
            default => PDO::PARAM_STR,
        };
    }
}
