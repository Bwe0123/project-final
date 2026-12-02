<?php
/**
 * Creates the Tropa database from scratch. Run it once from the terminal:
 *
 *     php database/setup.php
 *
 * What it does:
 *   1. connects to PostgreSQL as a superuser ("postgres");
 *   2. creates the application user and the database from config.local.php
 *      (by default: user "tropa_app", database "tropa") if they don't exist yet;
 *   3. runs schema.sql (the 13 tables) and seed.sql (the test data);
 *   4. gives the application user only the rights it needs: read and change rows,
 *      but not drop tables (principle of least privilege).
 *
 * The superuser password is NOT saved anywhere. It is read from the environment
 * variable DB_ADMIN_PASSWORD, or typed in the terminal when the script asks.
 * Running the script again rebuilds all tables and puts the test data back.
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
require APP_PATH . '/Core/Config.php';

const IDENTIFIER_PATTERN = '/^[a-z_][a-z0-9_]*$/';

main();

function main(): void
{
    $app = Config::get('db');
    $adminUser = getenv('DB_ADMIN_USER') ?: 'postgres';
    $adminPassword = getenv('DB_ADMIN_PASSWORD') ?: askHidden("Password of the PostgreSQL user \"$adminUser\": ");

    assertValidIdentifier($app['name']);
    assertValidIdentifier($app['user']);

    step("Connecting to PostgreSQL at {$app['host']}:{$app['port']} as $adminUser");
    $server = connect($app, 'postgres', $adminUser, $adminPassword);

    $usesOwnUser = $app['user'] !== $adminUser;
    if ($usesOwnUser) {
        step("Creating the application user \"{$app['user']}\"");
        createOrUpdateRole($server, $app['user'], $app['password']);
    }

    step("Creating the database \"{$app['name']}\"");
    createDatabaseIfMissing($server, $app['name']);

    $database = connect($app, $app['name'], $adminUser, $adminPassword);
    step('Creating the tables (schema.sql)');
    $database->exec(file_get_contents(__DIR__ . '/schema.sql'));
    step('Adding the test data (seed.sql)');
    $database->exec(file_get_contents(__DIR__ . '/seed.sql'));

    if ($usesOwnUser) {
        step("Giving \"{$app['user']}\" the rights it needs");
        grantApplicationRights($database, $app['name'], $app['user']);
    }

    step('Checking the connection of the application');
    printSummary(connect($app, $app['name'], $app['user'], $app['password']));
}

function connect(array $settings, string $databaseName, string $user, string $password): PDO
{
    $dsn = "pgsql:host={$settings['host']};port={$settings['port']};dbname=$databaseName;sslmode={$settings['sslmode']}";
    try {
        return new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    } catch (PDOException $error) {
        fail("Can't connect as \"$user\" to \"$databaseName\": " . $error->getMessage());
    }
}

function createOrUpdateRole(PDO $server, string $role, string $password): void
{
    if ($password === '') {
        fail("Set a password for \"$role\" in config.local.php (see config.example.php).");
    }

    $exists = $server->prepare('SELECT 1 FROM pg_roles WHERE rolname = :role');
    $exists->execute(['role' => $role]);

    // CREATE ROLE can't use placeholders, so the name is checked by a pattern and the password is quoted
    $command = $exists->fetchColumn() ? 'ALTER ROLE' : 'CREATE ROLE';
    $server->exec("$command $role LOGIN PASSWORD " . $server->quote($password));
}

function createDatabaseIfMissing(PDO $server, string $name): void
{
    $exists = $server->prepare('SELECT 1 FROM pg_database WHERE datname = :name');
    $exists->execute(['name' => $name]);
    if (!$exists->fetchColumn()) {
        $server->exec("CREATE DATABASE $name ENCODING 'UTF8' TEMPLATE template0");
    }
}

function grantApplicationRights(PDO $database, string $databaseName, string $role): void
{
    $database->exec("
        GRANT CONNECT ON DATABASE $databaseName TO $role;
        GRANT USAGE ON SCHEMA public TO $role;
        GRANT SELECT, INSERT, UPDATE, DELETE, TRUNCATE ON ALL TABLES IN SCHEMA public TO $role;
        GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO $role;
    ");
}

function printSummary(PDO $database): void
{
    $tables = ['users', 'regions', 'categories', 'adventures', 'adventure_months', 'adventure_group_types',
        'adventure_includes', 'bookings', 'booking_status_history', 'reviews', 'favorites', 'messages', 'password_resets'];

    echo PHP_EOL . "  Table                    Rows" . PHP_EOL;
    foreach ($tables as $table) {
        $count = $database->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        printf("  %-24s %4d%s", $table, $count, PHP_EOL);
    }

    echo PHP_EOL . "Done! Start the website with:  php -S localhost:8000 router.php" . PHP_EOL;
    echo "Then open http://localhost:8000 and log in as admin@tropa.kz / admin1234" . PHP_EOL;
}

function assertValidIdentifier(string $name): void
{
    if (!preg_match(IDENTIFIER_PATTERN, $name)) {
        fail("\"$name\" is not a valid name: use lower-case letters, digits and _ only.");
    }
}

/** Reads a password from the terminal without showing it. */
function askHidden(string $question): string
{
    echo $question;
    $isTerminal = function_exists('posix_isatty') && posix_isatty(STDIN);
    if ($isTerminal) {
        shell_exec('stty -echo');
    }
    $answer = rtrim((string) fgets(STDIN), "\r\n");
    if ($isTerminal) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }
    return $answer;
}

function step(string $message): void
{
    echo "→ $message" . PHP_EOL;
}

function fail(string $message): never
{
    fwrite(STDERR, PHP_EOL . "✕ $message" . PHP_EOL);
    exit(1);
}
