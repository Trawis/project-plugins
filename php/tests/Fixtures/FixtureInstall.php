<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Fixtures;

use Trawis\Base\Setup\AppInstall;

final class FixtureInstall extends AppInstall
{
    public function name(): string
    {
        return 'Testna aplikacija';
    }

    public function databases(): array
    {
        return ['sqlite'];
    }

    public function administrators(): array
    {
        return ['table' => 'people', 'password' => 'password_hash', 'where' => 'is_admin = 1'];
    }

    public function createAdministrator(string $email, string $password, string $name): void {}

    public function tables(): array
    {
        return ['people'];
    }

    public function files(): array
    {
        return ['public/app.js'];
    }

    public function earlierLocks(): array
    {
        return ['var/old.lock'];
    }
}
