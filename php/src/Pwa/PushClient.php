<?php

declare(strict_types=1);

namespace Trawis\Base\Pwa;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Log\NullLogger;

/** Sends one message. Queues, retries and texts belong to the app. Needs minishlink/web-push. */
class PushClient
{
    /** @param  array{subject?: ?string, publicKey?: ?string, privateKey?: ?string}  $vapid */
    public function __construct(#[\SensitiveParameter] private readonly array $vapid) {}

    /**
     * @param  array{TTL?: int, topic?: string, urgency?: string}  $options
     * @return int HTTP status of the push service, or 0 when it could not be reached. See isGone().
     */
    public function send(PushAddress $address, string $payload, array $options = []): int
    {
        $factory = new HttpFactory;
        // Without a logger the library raises an error when the optional GMP and BCMath extensions are missing.
        $client = new WebPush(['VAPID' => $this->vapid], $options, client: self::http(), requestFactory: $factory, streamFactory: $factory, logger: new NullLogger);

        return $client->sendOneNotification(self::subscription($address), $payload)->getResponse()?->getStatusCode() ?? 0;
    }

    /** The browser removed the subscription: delete it instead of trying again. */
    public static function isGone(int $status): bool
    {
        return $status === 404 || $status === 410;
    }

    /** A silent service must not block later messages, and a redirect must not lead to another host. */
    public static function http(int $timeout = 10): Client
    {
        return new Client(['timeout' => $timeout, 'connect_timeout' => 5, 'allow_redirects' => false]);
    }

    /** aes128gcm (RFC 8291) is required by Safari and iOS; the library's default is older. */
    public static function subscription(PushAddress $address): Subscription
    {
        return Subscription::create(['endpoint' => $address->endpoint, 'keys' => ['p256dh' => $address->p256dh, 'auth' => $address->auth], 'contentEncoding' => 'aes128gcm']);
    }
}
