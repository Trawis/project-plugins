<?php

declare(strict_types=1);

namespace Trawis\Base\Settings;

use InvalidArgumentException;

/**
 * Turns the installer form's optional part into .env values. Needs no framework. Never sends anything and
 * never puts an entered value into an error message.
 */
final class OptionalFeatures
{
    private const SMTP = ['smtp_host' => 'SMTP_HOST', 'smtp_port' => 'SMTP_PORT', 'smtp_encryption' => 'SMTP_ENCRYPTION', 'smtp_username' => 'SMTP_USERNAME', 'smtp_password' => 'SMTP_PASSWORD', 'mail_from' => 'MAIL_FROM'];

    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $available  what this app offers: smtp, pwa, push, captcha, indexing
     * @return array<string, string>
     */
    public static function environment(array $input, array $available): array
    {
        $env = [];
        foreach (['smtp' => 'SMTP_ENABLED', 'pwa' => 'PWA_ENABLED', 'push' => 'PUSH_ENABLED', 'captcha' => 'CAPTCHA_ENABLED', 'indexing' => 'INDEXING_ENABLED'] as $feature => $key) {
            $on = ($input[$feature.'_enabled'] ?? '') === '1';
            if ($on && ! in_array($feature, $available, true)) {
                throw new InvalidArgumentException('Feature is not available: '.$feature.'.');
            }
            if (in_array($feature, $available, true)) {
                $env[$key] = $on ? 'true' : 'false';
            }
        }
        if (($env['PUSH_ENABLED'] ?? '') === 'true' && ($env['PWA_ENABLED'] ?? '') !== 'true') {
            throw new InvalidArgumentException('Web Push requires PWA.');
        }
        if (($env['SMTP_ENABLED'] ?? '') === 'true') {
            $env += self::smtp($input);
        }
        if (($env['CAPTCHA_ENABLED'] ?? '') === 'true') {
            $env += self::captcha($input);
        }

        return $env;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private static function smtp(array $input): array
    {
        $env = [];
        foreach (self::SMTP as $field => $key) {
            $env[$key] = self::text($input[$field] ?? null, 'Invalid SMTP configuration.');
        }
        if (! preg_match('/^[A-Za-z0-9.-]+$/D', $env['SMTP_HOST']) || ! ctype_digit($env['SMTP_PORT']) || (int) $env['SMTP_PORT'] < 1 || (int) $env['SMTP_PORT'] > 65535
            || ! in_array($env['SMTP_ENCRYPTION'], ['tls', 'ssl'], true) || ! filter_var($env['MAIL_FROM'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid SMTP configuration.');
        }

        return $env;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private static function captcha(array $input): array
    {
        $env = [];
        foreach (['captcha_site_key' => 'CAPTCHA_SITE_KEY', 'captcha_secret_key' => 'CAPTCHA_SECRET_KEY'] as $field => $key) {
            $env[$key] = trim(self::text($input[$field] ?? null, 'Invalid CAPTCHA configuration.'));
            if (! preg_match('/^[A-Za-z0-9._~-]+$/D', $env[$key])) {
                throw new InvalidArgumentException('Invalid CAPTCHA configuration.');
            }
        }

        return $env;
    }

    private static function text(mixed $value, string $error): string
    {
        if (! is_string($value) || trim($value) === '' || strlen($value) > 512 || preg_match('/[\x00-\x1f\x7f]/', $value)) {
            throw new InvalidArgumentException($error);
        }

        return $value;
    }
}
