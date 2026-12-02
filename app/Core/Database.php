<?php
/**
 * The connection to PostgreSQL.
 *
 * Pattern: SINGLETON — the whole request shares ONE PDO connection.
 * The first call of Database::connection() connects, the next calls reuse it.
 *
 * Only the repositories (app/Repositories) send SQL. Services use
 * Database::transaction() when several queries must succeed or fail together.
 */

declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        self::$connection ??= self::connect();
        return self::$connection;
    }

    /**
     * Runs $work inside one transaction:
     *   BEGIN → $work() → COMMIT, or ROLLBACK if anything throws an exception.
     * So the database never keeps half of the changes.
     */
    public static function transaction(callable $work): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }

    private static function connect(): PDO
    {
        $settings = Config::get('db');
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
            $settings['host'],
            $settings['port'],
            $settings['name'],
            $settings['sslmode']
        );

        $pdo = new PDO($dsn, $settings['user'], $settings['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // every SQL error becomes a PDOException
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // rows come as ['column' => value]
            PDO::ATTR_EMULATE_PREPARES => false,               // real prepared statements on the server
        ]);

        // CURRENT_DATE and now() in SQL use the same time zone as PHP
        $pdo->exec('SET TIME ZONE ' . $pdo->quote(Config::get('app.timezone')));

        return $pdo;
    }
}
