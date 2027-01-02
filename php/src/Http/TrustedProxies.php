<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

/**
 * Servers between the visitor and the app, whose word about the visitor's address counts. Nobody else's does: anybody can send such a header.
 * Without this, every visitor behind a proxy has the proxy's address, and all of them share one limit of attempts.
 */
final class TrustedProxies
{
    /** https://www.cloudflare.com/ips/, 2 January 2027 */
    private const CLOUDFLARE = ['173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22', '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32'];

    public static function register(): void
    {
        TrustProxies::at(self::addresses(config('base.http.proxies')));
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
    }

    /**
     * @param  mixed  $setting  "cloudflare", or addresses and ranges with commas between them
     * @return list<string>
     */
    public static function addresses(mixed $setting): array
    {
        $addresses = [];
        foreach (is_string($setting) ? explode(',', $setting) : [] as $part) {
            $part = strtolower(trim($part));
            if ($part === 'cloudflare') {
                array_push($addresses, ...self::CLOUDFLARE);
            } elseif (filter_var(explode('/', $part, 2)[0], FILTER_VALIDATE_IP) && preg_match('~^[0-9a-f:.]+(?:/\d{1,3})?$~D', $part)) {
                $addresses[] = $part;
            }
        }

        return $addresses;
    }

    /** @return string|null the proxy's address, when the app takes it for the visitor's */
    public static function mistaken(Request $request): ?string
    {
        $told = trim(explode(',', (string) ($request->headers->get('CF-Connecting-IP') ?? $request->headers->get('X-Forwarded-For')))[0]);

        return filter_var($told, FILTER_VALIDATE_IP) && $told !== $request->ip() ? $request->ip() : null;
    }
}
