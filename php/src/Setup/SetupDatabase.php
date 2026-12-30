<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

use Closure;
use PDO;
use PDOException;

/** The connection that setup uses before Laravel runs. */
final class SetupDatabase
{
    /** @param  array<string, string>  $env */
    public static function connect(array $env, string $sqlite): PDO
    {
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
        if (($env['DB_CONNECTION'] ?? 'mysql') === 'sqlite') {
            return new PDO('sqlite:'.(($env['DB_DATABASE'] ?? '') ?: $sqlite), null, null, $options);
        }
        $host = $env['DB_HOST'] ?? '127.0.0.1';
        $port = $env['DB_PORT'] ?? '3306';
        $name = $env['DB_DATABASE'] ?? '';
        if (! preg_match('/^[a-zA-Z0-9.:\[\]_-]+$/D', $host) || ! ctype_digit($port) || (int) $port < 1 || (int) $port > 65535 || $name === '' || preg_match('/[;\x00-\x1f\x7f]/', $name)) {
            throw new SetupProblem('database_settings');
        }

        return new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $env['DB_USERNAME'] ?? '', $env['DB_PASSWORD'] ?? '', $options + [PDO::ATTR_TIMEOUT => 5]);
    }

    /**
     * Some hosts have no local socket for "localhost". Tries TCP once, but never after a refused password.
     *
     * @param  array<string, string>  $env
     * @param  Closure(array<string, string>): PDO  $connect
     * @return array{array<string, string>, PDO}
     */
    public static function first(array $env, Closure $connect): array
    {
        try {
            return [$env, $connect($env)];
        } catch (PDOException $error) {
            if (($env['DB_CONNECTION'] ?? '') !== 'mysql' || ($env['DB_HOST'] ?? '') !== 'localhost' || ! in_array(self::code($error), [2002, 2003], true)) {
                throw $error;
            }
            $env['DB_HOST'] = '127.0.0.1';

            return [$env, $connect($env)];
        }
    }

    public static function code(PDOException $error): int
    {
        $code = $error->errorInfo[1] ?? $error->getCode();

        return is_numeric($code) ? (int) $code : 0;
    }

    /** The key of a text that says what to check; the server's own words can hold names and addresses. */
    public static function problem(PDOException $error): string
    {
        return match (self::code($error)) {
            1044, 1142, 1143, 1227 => 'database_rights',
            1045, 1698 => 'database_sign_in',
            1049 => 'database_missing',
            2002, 2003, 2005 => 'database_server',
            default => 'database',
        };
    }

    /** Changes that belong together need transactions. An existing table is never converted without asking. */
    public static function requireInnoDb(PDO $database): void
    {
        if ($database->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            return;
        }
        $available = false;
        foreach ($database->query('SHOW ENGINES')->fetchAll(PDO::FETCH_ASSOC) as $engine) {
            $available = $available || (strcasecmp((string) $engine['Engine'], 'InnoDB') === 0 && in_array(strtoupper((string) $engine['Support']), ['YES', 'DEFAULT'], true));
        }
        if (! $available) {
            throw new SetupProblem('innodb');
        }
        if ($database->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND UPPER(COALESCE(ENGINE, '')) <> 'INNODB'")->fetchColumn() !== false) {
            throw new SetupProblem('other_tables');
        }
    }
}
