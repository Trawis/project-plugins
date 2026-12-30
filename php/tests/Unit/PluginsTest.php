<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Unit;

use InvalidArgumentException;
use Trawis\Base\BaseServiceProvider;
use Trawis\Base\Plugins;
use Trawis\Base\Tests\TestCase;

final class PluginsTest extends TestCase
{
    public function test_an_app_without_plugins_gets_none(): void
    {
        self::assertSame([], config('base.plugins'));
        self::assertSame([], Plugins::providers([]));
        self::assertArrayHasKey(BaseServiceProvider::class, $this->app->getLoadedProviders());
    }

    public function test_a_misspelled_plugin_is_reported(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('capcha');
        Plugins::providers(['capcha']);
    }
}
