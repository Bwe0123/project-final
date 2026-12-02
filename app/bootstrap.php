<?php
/**
 * Bootstrap — the first file of every request (pages and API).
 *
 * In this order it:
 *   1. defines the project paths;
 *   2. registers the autoloader, so classes are loaded without "require";
 *   3. loads the helper functions used in templates;
 *   4. turns PHP warnings into exceptions and sets the time zone;
 *   5. starts the session (who is logged in).
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', __DIR__);

/*
 * Autoloader: "new BookingService()" → loads app/Services/BookingService.php.
 * Every class lives in a file with the same name in one of these folders.
 */
spl_autoload_register(function (string $className): void {
    foreach (['Core', 'Repositories', 'Services', 'Controllers'] as $folder) {
        $file = APP_PATH . "/$folder/$className.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require APP_PATH . '/helpers.php';

date_default_timezone_set(Config::get('app.timezone'));
ErrorHandler::register();
Session::start();
