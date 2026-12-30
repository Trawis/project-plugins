<?php

declare(strict_types=1);

namespace Trawis\Base\Captcha;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/** Checks a Cloudflare Turnstile answer. Every failure looks the same to the visitor, also when the provider is down. */
final class Turnstile
{
    public const ORIGIN = 'https://challenges.cloudflare.com';

    public function __construct(
        private readonly bool $enabled,
        private readonly string $siteKey,
        #[\SensitiveParameter] private readonly string $secretKey,
        private readonly string $hostname,
        private readonly int $attempts,
    ) {}

    public function enabled(): bool
    {
        return $this->enabled;
    }

    /** The public key for the page, or '' when no challenge should be shown. */
    public function siteKey(): string
    {
        return $this->enabled ? $this->siteKey : '';
    }

    /** @param  string  $action  the name of the form, so that an answer from another form is refused */
    public function verify(mixed $token, string $action, ?string $ip): bool
    {
        if (! $this->enabled) {
            return true;
        }
        if ($this->siteKey === '' || $this->secretKey === '' || ! is_string($token) || $token === '' || strlen($token) > 2048 || preg_match('/[\x00-\x1f\x7f]/', $token)) {
            return false;
        }
        try {
            // One address must not be able to use the app for endless requests to the provider.
            $limit = 'captcha:'.$action.':'.hash('sha256', (string) $ip);
            if (RateLimiter::tooManyAttempts($limit, $this->attempts)) {
                return false;
            }
            RateLimiter::hit($limit, 900);
            $response = Http::asForm()->connectTimeout(3)->timeout(5)->withoutRedirecting()
                ->post(self::ORIGIN.'/turnstile/v0/siteverify', ['secret' => $this->secretKey, 'response' => $token, 'remoteip' => $ip]);
            $result = $response->successful() ? $response->json() : null;

            return is_array($result) && self::accepts($result, $this->hostname, $action);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * The provider returns the host and the action; requiring both stops an answer from another site or form.
     *
     * @param  array<string, mixed>  $result
     */
    public static function accepts(array $result, string $hostname, string $action): bool
    {
        $expected = strtolower(rtrim($hostname, '.'));
        $actual = is_string($result['hostname'] ?? null) ? strtolower(rtrim($result['hostname'], '.')) : '';

        return ($result['success'] ?? false) === true && $expected !== '' && hash_equals($expected, $actual)
            && is_string($result['action'] ?? null) && hash_equals($action, $result['action']);
    }
}
