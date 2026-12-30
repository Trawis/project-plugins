<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Unit\Settings;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trawis\Base\Settings\AppUrl;

final class AppUrlTest extends TestCase
{
    /** @return iterable<array{string, string}> */
    public static function addresses(): iterable
    {
        yield ['https://App.example.test/', 'https://app.example.test'];
        yield ['https://app.example.test:443', 'https://app.example.test'];
        yield ['http://app.example.test:80', 'http://app.example.test'];
        yield ['https://app.example.test:8443', 'https://app.example.test:8443'];
        yield ['https://[::1]/', 'https://[::1]'];
        foreach (['', 'app.example.test', 'ftp://app.example.test', 'https://app.example.test/path', 'https://user:pass@app.example.test', 'https://app.example.test?x=1', 'https://app.example.test#x', 'https://app.example.test:0'] as $refused) {
            yield [$refused, ''];
        }
    }

    #[DataProvider('addresses')]
    public function test_only_a_plain_origin_is_accepted(string $url, string $expected): void
    {
        self::assertSame($expected, AppUrl::canonical($url));
    }

    public function test_the_opened_address_ignores_forwarded_headers_and_bad_hosts(): void
    {
        self::assertSame('https://app.example.test', AppUrl::fromServer(['HTTP_HOST' => 'app.example.test', 'HTTP_X_FORWARDED_HOST' => 'evil.example.test'], true));
        self::assertSame('http://localhost:8080', AppUrl::fromServer(['SERVER_NAME' => 'localhost:8080'], false));
        self::assertSame('', AppUrl::fromServer(['HTTP_HOST' => 'app.example.test/<script>'], true));
        self::assertSame('', AppUrl::fromServer([], true));
    }
}
