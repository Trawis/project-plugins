<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

use PDO;

/** What the shared installer has to know about one app. The app extends it in setup/Install.php. */
abstract class AppInstall
{
    public function __construct(public readonly Installation $installation) {}

    /** The name until the person who installs the app chooses another. */
    abstract public function name(): string;

    /** @return array{table: string, password: string, where: string} the table of accounts and which rows are active administrators */
    abstract public function administrators(): array;

    /** Creates the first administrator and closes admin_bootstrap, after the migrations. The values were checked before. */
    abstract public function createAdministrator(string $email, #[\SensitiveParameter] string $password, string $name): void;

    /** @return list<string> tables that must exist afterwards */
    abstract public function tables(): array;

    /** @return list<string> files that the pages need, from the app's root */
    abstract public function files(): array;

    /** @return list<string> names of routes that must exist */
    public function routes(): array
    {
        return [];
    }

    /** @return list<string> Blade templates that must compile */
    public function views(): array
    {
        return [];
    }

    public function language(): string
    {
        return 'hr';
    }

    /** @return list<string> */
    public function databases(): array
    {
        return ['mysql'];
    }

    /** @return list<string> */
    public function extensions(): array
    {
        return ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl', 'pdo', 'session', 'tokenizer', 'xml'];
    }

    /** @return list<string> see OptionalFeatures */
    public function features(): array
    {
        return ['smtp', 'pwa', 'push', 'captcha', 'indexing'];
    }

    /** @return array<string, string> lines of .env that are the same in every new installation of this app */
    public function environment(): array
    {
        return [];
    }

    /** The version of an installation from before installation.json, or null when there is none. */
    public function earlierVersion(PDO $database): ?string
    {
        return null;
    }

    /** Older versions have to be upgraded to this one first. */
    public function oldestVersion(): ?string
    {
        return null;
    }

    /** @return list<string> lock files of earlier versions, so that their last requests end before anything changes */
    public function earlierLocks(): array
    {
        return [];
    }

    /** Before Laravel starts, for example to move files. Must be able to run again after an interruption. */
    public function beforeStart(): void {}

    /** After the migrations. Must be able to run again. */
    public function afterMigrations(): void {}

    /** @return list<string> files of earlier versions, from the app's root; an upload over the old folder leaves them behind */
    public function retiredFiles(): array
    {
        return [];
    }

    /** @return array<string, callable(): bool> further checks at the end, by their label for people */
    public function checks(): array
    {
        return [];
    }

    /** @return list<string> what nobody but the owner can check, for example that cron is set up */
    public function reminders(): array
    {
        return [];
    }
}
