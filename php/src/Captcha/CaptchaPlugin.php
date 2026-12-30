<?php

declare(strict_types=1);

namespace Trawis\Base\Captcha;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class CaptchaPlugin extends ServiceProvider
{
    public function register(): void
    {
        // Not shared, so that a changed setting applies at once in tests and long-running commands.
        $this->app->bind(Turnstile::class, static function (Application $app): Turnstile {
            $config = $app->make('config');

            return new Turnstile(
                (bool) $config->get('base.captcha.enabled'),
                trim((string) $config->get('base.captcha.site_key')),
                trim((string) $config->get('base.captcha.secret_key')),
                (string) parse_url((string) $config->get('app.url'), PHP_URL_HOST),
                (int) $config->get('base.captcha.attempts'),
            );
        });
    }
}
