<?php
/**
 * Gives an account the administrator role, or takes it away. Run it from the project folder:
 *
 *     php database/make-admin.php your@email.com          → becomes an admin
 *     php database/make-admin.php your@email.com user     → back to a normal user
 *
 * Handy after you registered your own account on the website.
 * It uses the same database settings as the website (config.local.php).
 * The website reads the role from the database on every request,
 * so a reload of the page is enough — the "Admin" menu appears at once.
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
foreach (['Core/Config', 'Core/Database', 'Repositories/Repository', 'Repositories/UserRepository'] as $file) {
    require APP_PATH . "/$file.php";
}

const ROLES = ['admin', 'user'];

main($argv);

function main(array $arguments): void
{
    $email = trim($arguments[1] ?? '');
    $role = $arguments[2] ?? 'admin';

    if ($email === '' || !in_array($role, ROLES, true)) {
        fail('How to use it:  php database/make-admin.php <email> [admin|user]');
    }

    try {
        changeRole($email, $role);
    } catch (PDOException $error) {
        fail("Can't reach the database. Is PostgreSQL running? Check config.local.php.\n  " . $error->getMessage());
    }
}

function changeRole(string $email, string $role): void
{
    $users = new UserRepository();
    $user = $users->findByEmail($email)
        ?? fail("There is no account with the email $email. Register it on the website first.");

    $name = "{$user['firstName']} {$user['lastName']} ({$user['email']})";
    if ($user['role'] === $role) {
        echo "$name is already: $role" . PHP_EOL;
        return;
    }

    $users->updateRole($user['id'], $role);
    echo "✓ $name is now: $role" . PHP_EOL;
    echo $role === 'admin'
        ? 'Reload the website — the "Admin" menu is there now.' . PHP_EOL
        : 'Reload the website — the admin panel is closed for this account now.' . PHP_EOL;
}

function fail(string $message): never
{
    fwrite(STDERR, "✕ $message" . PHP_EOL);
    exit(1);
}
