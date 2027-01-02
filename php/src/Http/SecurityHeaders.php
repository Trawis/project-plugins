<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Trawis\Base\Captcha\Turnstile;

final class SecurityHeaders
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        // PHP adds its version on its own.
        header_remove('X-Powered-By');
        $headers = $response->headers;
        $headers->set('Content-Security-Policy', self::policy($this->showsCaptcha($request)));
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'no-referrer');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if (config('base.http.hsts') === 'always' || $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    /** The same rules in both forms, so that a page without a challenge loads nothing from the provider. */
    public static function policy(bool $captcha): string
    {
        $provider = $captcha ? ' '.Turnstile::ORIGIN : '';

        return "default-src 'self'; script-src 'self'{$provider}; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'{$provider}; worker-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'"
            .($captcha ? '; frame-src '.Turnstile::ORIGIN : '');
    }

    private function showsCaptcha(Request $request): bool
    {
        $routes = (array) config('base.http.captcha_on');

        return config('base.captcha.enabled') && ($routes === ['*'] || $request->routeIs(...$routes));
    }
}
