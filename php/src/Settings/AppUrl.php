<?php

declare(strict_types=1);

namespace Trawis\Base\Settings;

/** The app always runs at the root of one HTTP(S) origin. Needs no framework, so the installer can use it. */
final class AppUrl
{
    /** Lower-case origin without a default port or a trailing slash, or '' when the address is not a plain origin. */
    public static function canonical(string $url): string
    {
        $parts = filter_var($url, FILTER_VALIDATE_URL) ? parse_url($url) : false;
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || ! in_array($parts['path'] ?? '', ['', '/'], true)) {
            return '';
        }
        $scheme = strtolower($parts['scheme']);
        $standard = ['http' => 80, 'https' => 443][$scheme] ?? null;
        $port = $parts['port'] ?? $standard;
        if ($standard === null || $port < 1) {
            return '';
        }

        return $scheme.'://'.strtolower($parts['host']).($port === $standard ? '' : ':'.$port);
    }

    /**
     * The origin that the browser opened. Only a default for the installer form and a value to compare with; forwarded headers are never used.
     *
     * @param  array<string, mixed>  $server
     */
    public static function fromServer(array $server, bool $https): string
    {
        $host = $server['HTTP_HOST'] ?? $server['SERVER_NAME'] ?? '';
        if (! is_string($host) || strlen($host) > 253 || ! preg_match('/^(?:[a-zA-Z0-9][a-zA-Z0-9.-]*|\[[0-9a-fA-F:]+\])(?::[0-9]{1,5})?$/D', $host)) {
            return '';
        }

        return self::canonical(($https ? 'https' : 'http').'://'.$host);
    }
}
