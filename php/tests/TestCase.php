<?php

declare(strict_types=1);

namespace Trawis\Base\Tests;

use Trawis\Base\BaseServiceProvider;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    /** @var array<string, mixed> The content of the app's config/base.php */
    protected array $base = [];

    protected function getPackageProviders($app): array
    {
        return [BaseServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.url', 'https://app.example.test');
        $app['config']->set('base', $this->base);
    }
}
