<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

use PDO;
use Trawis\Base\Accounts\CommonPasswords;

/** Who may run the setup: the first visitor of an empty installation, afterwards only an administrator with their password. */
final class Administrators
{
    private const ATTEMPTS = 10;

    private const SECONDS = 900;

    public function __construct(private readonly AppInstall $app) {}

    /** Whether the first administrator still has to be created. */
    public function missing(PDO $database): bool
    {
        $tables = array_map(strval(...), self::tables($database));
        $accounts = $this->app->administrators();
        $count = in_array($accounts['table'], $tables, true) ? (int) $database->query('SELECT COUNT(*) FROM '.$accounts['table'].' WHERE '.$accounts['where'])->fetchColumn() : 0;
        $gate = in_array('admin_bootstrap', $tables, true) ? $database->query('SELECT completed_at FROM admin_bootstrap WHERE id = 1')->fetch(PDO::FETCH_ASSOC) : null;
        if ($count === 0 && ($gate === null || (is_array($gate) && $gate['completed_at'] === null))) {
            return true;
        }
        // Once closed, the first step never opens again, also when the accounts are gone.
        if ($count === 0 || ! is_array($gate) || $gate['completed_at'] === null) {
            throw new SetupProblem('administrators');
        }

        return false;
    }

    /** Limits attempts per address, so that one visitor can't lock the administrator out of an upgrade. */
    public function signIn(PDO $database, string $email, #[\SensitiveParameter] string $password, string $address): void
    {
        $files = $this->app->installation;
        $path = $files->privatePath('setup-attempts.json');
        $stored = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
        $now = time();
        $clients = array_filter(is_array($stored) && is_array($stored['clients'] ?? null) ? $stored['clients'] : [],
            static fn (mixed $client): bool => is_array($client) && is_int($client['until'] ?? null) && is_int($client['count'] ?? null) && $client['until'] > $now);
        $client = hash('sha256', $address);
        $attempts = $clients[$client] ?? ['until' => $now + self::SECONDS, 'count' => 0];
        if ($attempts['count'] >= self::ATTEMPTS) {
            throw new SetupProblem('too_many');
        }
        $attempts['count']++;
        $clients[$client] = $attempts;
        $files->write($path, json_encode(['clients' => array_slice($clients, -1000, null, true)], JSON_THROW_ON_ERROR));

        $accounts = $this->app->administrators();
        $query = $database->prepare('SELECT '.$accounts['password'].' FROM '.$accounts['table'].' WHERE email = ? AND '.$accounts['where']);
        $query->execute([mb_strtolower(trim($email))]);
        $hash = $query->fetchColumn();
        if (! is_string($hash) || strlen($password) > 72 || str_contains($password, "\0") || ! password_verify($password, $hash)) {
            throw new SetupProblem('sign_in');
        }
        unset($clients[$client]);
        $files->write($path, json_encode(['clients' => $clients], JSON_THROW_ON_ERROR));
    }

    /**
     * Checks the details of the first administrator before anything is saved.
     *
     * @param  array<string, string>  $input
     * @return array{email: string, password: string, name: string}
     */
    public static function details(#[\SensitiveParameter] array $input): array
    {
        $email = mb_strtolower(trim($input['admin_email'] ?? ''));
        $password = $input['admin_password'] ?? '';
        $name = trim($input['display_name'] ?? '');
        if (strlen($email) > 254 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new SetupProblem('email');
        }
        if (! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 120 || preg_match('/[\p{Cc}\p{Cf}]/u', $name)) {
            throw new SetupProblem('person');
        }
        if ($password !== ($input['admin_confirmation'] ?? '') || strlen($password) > 72 || str_contains($password, "\0") || ! mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') < 8) {
            throw new SetupProblem('password');
        }
        if (CommonPasswords::contains($password, $email, $input['app_name'] ?? '')) {
            throw new SetupProblem('password_common');
        }

        return ['email' => $email, 'password' => $password, 'name' => $name];
    }

    /** @return list<string> */
    public static function tables(PDO $database): array
    {
        return array_values($database->query($database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
            ? "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
            : 'SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    }
}
