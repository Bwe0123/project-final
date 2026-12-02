<?php
/**
 * Settings of the application.
 *
 * Where the values come from (each step overrides the previous one):
 *   1. the defaults below;
 *   2. config.local.php in the project root — settings of YOUR computer
 *      (database password). It is listed in .gitignore, so it never goes to git;
 *   3. environment variables — used on a hosting: DATABASE_URL, or DB_HOST, DB_PORT,
 *      DB_NAME, DB_USER, DB_PASSWORD, APP_ENV, and APP_URL (address of the website).
 *
 * Read the values with Config::get('db.host').
 */

declare(strict_types=1);

$settings = [
    'app' => [
        'env' => 'development',        // 'production' hides error details and demo-only helpers
        'timezone' => 'Asia/Almaty',
    ],
    'db' => [
        'host' => '127.0.0.1',
        'port' => 5432,
        'name' => 'tropa',
        'user' => 'tropa_app',
        'password' => '',
        'sslmode' => 'prefer',         // hosted databases usually need 'require'
    ],
];

$localConfigFile = BASE_PATH . '/config.local.php';
if (is_file($localConfigFile)) {
    $settings = array_replace_recursive($settings, require $localConfigFile);
}

// DATABASE_URL looks like: postgres://user:password@host:5432/dbname?sslmode=require
$databaseUrl = getenv('DATABASE_URL');
if ($databaseUrl !== false && $databaseUrl !== '') {
    $url = parse_url($databaseUrl);
    parse_str($url['query'] ?? '', $urlOptions);
    $settings['db'] = [
        'host' => $url['host'] ?? $settings['db']['host'],
        'port' => $url['port'] ?? 5432,
        'name' => ltrim($url['path'] ?? '', '/'),
        'user' => urldecode($url['user'] ?? ''),
        'password' => urldecode($url['pass'] ?? ''),
        'sslmode' => $urlOptions['sslmode'] ?? 'require',
    ];
}

$environmentVariables = [
    'DB_HOST' => 'host',
    'DB_PORT' => 'port',
    'DB_NAME' => 'name',
    'DB_USER' => 'user',
    'DB_PASSWORD' => 'password',
    'DB_SSLMODE' => 'sslmode',
];
foreach ($environmentVariables as $variable => $key) {
    $value = getenv($variable);
    if ($value !== false && $value !== '') {
        $settings['db'][$key] = $value;
    }
}

if (getenv('APP_ENV')) {
    $settings['app']['env'] = getenv('APP_ENV');
}

// the public address of the website (frontend), used in password reset links
if (getenv('APP_URL')) {
    $settings['app']['url'] = getenv('APP_URL');
}

return $settings;
