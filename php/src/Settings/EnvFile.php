<?php

declare(strict_types=1);

namespace Trawis\Base\Settings;

use Dotenv\Dotenv;
use RuntimeException;
use UnexpectedValueException;

/**
 * Reads the .env that the installer wrote, value for value. Laravel's env() would turn a password
 * such as "null" or "true" into another type and strip quotes from it.
 *
 * Works in config files, which load before the plugins.
 */
final class EnvFile
{
    /** Switches end in _ENABLED; these are the other ones. */
    private const BOOLEANS = ['APP_DEBUG', 'SESSION_EXPIRE_ON_CLOSE', 'SESSION_SECURE_COOKIE'];

    private const INTEGERS = ['SMTP_PORT', 'SESSION_LIFETIME'];

    /**
     * @param  callable(string, mixed=): mixed  $fallback  used for tests, development and servers configured without a .env file
     * @return callable(string, mixed=): mixed
     */
    public static function reader(string $path, callable $fallback): callable
    {
        if (! is_file($path)) {
            return $fallback;
        }
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Cannot read application configuration.');
        }
        $stored = Dotenv::parse($contents);
        // Only the installer's own file counts: a development .env keeps Laravel's rules.
        if (($stored['APP_ENV'] ?? null) !== 'production' || ! (isset($stored['DB_CONNECTION']) || isset($stored['DB_DATABASE']))) {
            return $fallback;
        }

        return static fn (string $key, mixed $default = null): mixed => array_key_exists($key, $stored) ? self::typed($key, (string) $stored[$key]) : $default;
    }

    private static function typed(string $key, string $value): string|bool|int
    {
        if (str_ends_with($key, '_ENABLED') || in_array($key, self::BOOLEANS, true)) {
            return match (strtolower($value)) {
                'true', '1', 'yes', 'on' => true,
                'false', '0', 'no', 'off' => false,
                default => throw new UnexpectedValueException('Invalid boolean application setting: '.$key),
            };
        }
        if (in_array($key, self::INTEGERS, true)) {
            if (! preg_match('/^-?[0-9]+$/D', $value)) {
                throw new UnexpectedValueException('Invalid integer application setting: '.$key);
            }

            return (int) $value;
        }

        return $value;
    }
}
