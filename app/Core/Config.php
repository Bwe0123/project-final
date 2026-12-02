<?php
/**
 * Read-only access to the settings from app/config.php.
 *
 *   Config::get('db.host')          → '127.0.0.1'
 *   Config::get('app.missing', 5)   → 5 (the default)
 */

declare(strict_types=1);

final class Config
{
    private static ?array $settings = null;

    /** A dot in the key means "go one level deeper": 'db.host' = $settings['db']['host']. */
    public static function get(string $key, mixed $default = null): mixed
    {
        self::$settings ??= self::load();

        $value = self::$settings;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    public static function isProduction(): bool
    {
        return self::get('app.env') === 'production';
    }

    /** A separate method, so the variables inside config.php can't overwrite ours. */
    private static function load(): array
    {
        return require APP_PATH . '/config.php';
    }
}
