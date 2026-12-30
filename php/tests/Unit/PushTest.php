<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Unit;

use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Trawis\Base\Pwa\PushAddress;
use Trawis\Base\Pwa\PushClient;
use Trawis\Base\Pwa\VapidKeys;

final class PushTest extends TestCase
{
    /** @return iterable<array{string, bool}> */
    public static function services(): iterable
    {
        foreach (['https://fcm.googleapis.com/fcm/send/x', 'https://web.push.apple.com/x', 'https://wns2-am3p.notify.windows.com/w/?token=x', 'https://updates.push.services.mozilla.com/wpush/v2/x'] as $url) {
            yield [$url, true];
        }
        foreach (['http://fcm.googleapis.com/x', 'https://fcm.googleapis.com.evil.test/x', 'https://evil.test/fcm.googleapis.com', 'https://fcm.googleapis.com:8443/x', 'https://user@fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://notify.windows.com.evil.test/x', "https://fcm.googleapis.com/x\ny", 'https://fcm.googleapis.com/'.str_repeat('a', 4096), ''] as $url) {
            yield [$url, false];
        }
    }

    #[DataProvider('services')]
    public function test_only_the_browser_vendors_services_are_accepted(string $url, bool $expected): void
    {
        self::assertSame($expected, PushAddress::accepts($url));
    }

    public function test_a_subscription_needs_complete_keys(): void
    {
        $input = ['endpoint' => 'https://fcm.googleapis.com/x', 'keys' => ['p256dh' => str_repeat('A', 87), 'auth' => str_repeat('b', 22)]];
        self::assertSame('https://fcm.googleapis.com/x', PushAddress::fromInput($input)?->endpoint);
        foreach ([null, 'text', [], ['endpoint' => ['x']] + $input, ['keys' => ['p256dh' => 'short', 'auth' => str_repeat('b', 22)]] + $input, ['keys' => ['p256dh' => str_repeat('A', 87)]] + $input] as $wrong) {
            self::assertNull(PushAddress::fromInput($wrong));
        }
    }

    public function test_generated_keys_are_valid_and_different_each_time(): void
    {
        $first = VapidKeys::environment('admin@example.test');
        self::assertTrue(VapidKeys::valid($first['VAPID_PUBLIC_KEY'], $first['VAPID_PRIVATE_KEY'], $first['VAPID_SUBJECT']));
        self::assertNotSame($first['VAPID_PRIVATE_KEY'], VapidKeys::environment('admin@example.test')['VAPID_PRIVATE_KEY']);
        self::assertFalse(VapidKeys::valid($first['VAPID_PUBLIC_KEY'], $first['VAPID_PRIVATE_KEY'], 'admin@example.test'));
        self::assertFalse(VapidKeys::valid(null, null, null));
    }

    public function test_an_unreachable_service_is_reported_as_zero(): void
    {
        $keys = VapidKeys::environment('admin@example.test');
        $address = new PushAddress('https://127.0.0.1:1/push', VapidKeys::environment('x@example.test')['VAPID_PUBLIC_KEY'], str_repeat('b', 22));
        $client = new PushClient(['subject' => $keys['VAPID_SUBJECT'], 'publicKey' => $keys['VAPID_PUBLIC_KEY'], 'privateKey' => $keys['VAPID_PRIVATE_KEY']]);
        self::assertSame(0, $client->send($address, '{"title":"Test"}'));
        self::assertSame('aes128gcm', PushClient::subscription($address)->getContentEncoding());
    }

    public function test_a_silent_service_does_not_block_and_redirects_are_not_followed(): void
    {
        self::assertFalse(PushClient::http()->getConfig('allow_redirects'));
        $silent = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($silent);
        $started = microtime(true);
        try {
            PushClient::http(1)->sendRequest(new Request('POST', 'http://'.stream_socket_get_name($silent, false).'/'));
            self::fail('A silent service must be reported.');
        } catch (ClientExceptionInterface) {
            self::assertLessThan(5, microtime(true) - $started);
        }
    }

    public function test_a_removed_subscription_is_recognized(): void
    {
        self::assertTrue(PushClient::isGone(410) && PushClient::isGone(404));
        self::assertFalse(PushClient::isGone(500) || PushClient::isGone(0));
    }
}
