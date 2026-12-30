<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Unit\Settings;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trawis\Base\Settings\OptionalFeatures;

final class OptionalFeaturesTest extends TestCase
{
    private const ALL = ['smtp', 'pwa', 'push', 'captcha', 'indexing'];

    private const FORM = [
        'smtp_enabled' => '1', 'smtp_host' => 'smtp.example.test', 'smtp_port' => '587', 'smtp_encryption' => 'tls',
        'smtp_username' => 'user', 'smtp_password' => 'secret value', 'mail_from' => 'app@example.test',
        'pwa_enabled' => '1', 'push_enabled' => '1', 'captcha_enabled' => '1', 'captcha_site_key' => '0x4AAA', 'captcha_secret_key' => '0x4BBB',
    ];

    public function test_everything_is_off_by_default(): void
    {
        self::assertSame(['SMTP_ENABLED' => 'false', 'PWA_ENABLED' => 'false', 'PUSH_ENABLED' => 'false', 'CAPTCHA_ENABLED' => 'false', 'INDEXING_ENABLED' => 'false'], OptionalFeatures::environment([], self::ALL));
        self::assertSame(['PWA_ENABLED' => 'false'], OptionalFeatures::environment([], ['pwa']));
    }

    public function test_valid_options_become_settings(): void
    {
        $env = OptionalFeatures::environment(self::FORM, self::ALL);
        self::assertSame('true', $env['PUSH_ENABLED']);
        self::assertSame('secret value', $env['SMTP_PASSWORD']);
        self::assertSame('0x4BBB', $env['CAPTCHA_SECRET_KEY']);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function mistakes(): iterable
    {
        yield 'push without the installed app' => [['pwa_enabled' => '']];
        yield 'host with a space' => [['smtp_host' => 'smtp example']];
        yield 'port zero' => [['smtp_port' => '0']];
        yield 'no encryption' => [['smtp_encryption' => 'none']];
        yield 'bad sender' => [['mail_from' => 'nobody']];
        yield 'line break in the password' => [['smtp_password' => "a\nb"]];
        yield 'missing secret key' => [['captcha_secret_key' => '']];
        yield 'site key with a quote' => [['captcha_site_key' => 'a"b']];
        yield 'a list instead of text' => [['smtp_username' => ['x']]];
    }

    /** @param  array<string, mixed>  $change */
    #[DataProvider('mistakes')]
    public function test_a_mistake_is_refused_without_showing_what_was_entered(array $change): void
    {
        try {
            OptionalFeatures::environment($change + self::FORM, self::ALL);
            self::fail('A mistake was accepted.');
        } catch (InvalidArgumentException $error) {
            self::assertStringNotContainsString('secret value', $error->getMessage());
        }
    }

    public function test_a_feature_that_the_app_does_not_offer_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OptionalFeatures::environment(['captcha_enabled' => '1'], ['smtp']);
    }
}
