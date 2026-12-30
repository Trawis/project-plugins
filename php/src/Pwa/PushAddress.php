<?php

declare(strict_types=1);

namespace Trawis\Base\Pwa;

/** Where one browser receives push messages, as PushSubscription.toJSON() sends it. */
final readonly class PushAddress
{
    /** The server posts to the address, so only the browser vendors' services are accepted. */
    private const SERVICES = '/^(?:fcm\.googleapis\.com|(?:[a-z0-9-]+\.)*(?:push\.services\.mozilla\.com|notify\.windows\.com|push\.apple\.com))$/D';

    public function __construct(public string $endpoint, public string $p256dh, public string $auth) {}

    /** Null when the browser sent something that no real subscription contains. */
    public static function fromInput(mixed $input): ?self
    {
        $endpoint = is_array($input) ? ($input['endpoint'] ?? null) : null;
        $keys = is_array($input) ? ($input['keys'] ?? null) : null;
        if (! is_string($endpoint) || ! self::accepts($endpoint) || ! is_array($keys)
            || ! is_string($keys['p256dh'] ?? null) || ! preg_match('/^[A-Za-z0-9_-]{87}=?$/D', $keys['p256dh'])
            || ! is_string($keys['auth'] ?? null) || ! preg_match('/^[A-Za-z0-9_-]{22}(?:==)?$/D', $keys['auth'])) {
            return null;
        }

        return new self($endpoint, $keys['p256dh'], $keys['auth']);
    }

    public static function accepts(string $endpoint): bool
    {
        $url = strlen($endpoint) <= 4096 && ! preg_match('/[\s\x00-\x1f\x7f]/', $endpoint) ? parse_url($endpoint) : false;

        return is_array($url) && ($url['scheme'] ?? '') === 'https' && ! isset($url['port']) && ! isset($url['user'])
            && preg_match(self::SERVICES, strtolower($url['host'] ?? '')) === 1;
    }
}
