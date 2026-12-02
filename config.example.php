<?php
/**
 * Example of the local settings.
 *
 * Copy this file to config.local.php and change the values for your computer.
 * config.local.php is listed in .gitignore, so passwords never go to git.
 *
 * Two ways to set up the database:
 *   A) automatic: keep user "tropa_app", choose any password below and run
 *          php database/setup.php
 *      (it creates the user, the database, the tables and the test data);
 *   B) manual in pgAdmin: create the database "tropa", run database/schema.sql
 *      and database/seed.sql in the Query Tool, and put your "postgres"
 *      user and password below.
 */

return [
    'app' => [
        'env' => 'development',   // 'production' on a real server
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 5432,
        'name' => 'tropa',
        'user' => 'tropa_app',
        'password' => 'change-me',
    ],
];
