<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Unit;

use InvalidArgumentException;
use Trawis\Base\BaseServiceProvider;
use Trawis\Base\Plugins;
use Trawis\Base\Tests\TestCase;

final class PluginsTest extends TestCase
{
    protected array $base = ['http' => ['captcha_on' => ['a', 'b']], 'pwa' => ['theme_color' => '#123456', 'push' => ['enabled' => true]]];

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

    public function test_an_app_writes_only_the_settings_it_changes(): void
    {
        self::assertSame('#123456', config('base.pwa.theme_color'));
        self::assertTrue(config('base.pwa.push.enabled'));
        self::assertSame('/pwa-icon-192.png', config('base.pwa.push.icon'));
        self::assertSame(['a', 'b'], config('base.http.captcha_on'));
        self::assertSame('secure', config('base.http.hsts'));
    }
}
