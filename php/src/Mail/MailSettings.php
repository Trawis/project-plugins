<?php

declare(strict_types=1);

namespace Trawis\Base\Mail;

/** The content of an app's config/mail.php, so that both apps send with the same rules. */
final class MailSettings
{
    /**
     * "tls" upgrades the connection with STARTTLS and never falls back to plain text, "ssl" is encrypted from the start.
     *
     * @param  callable(string, mixed=): mixed  $setting  see EnvFile::reader()
     * @return array<string, mixed>
     */
    public static function config(callable $setting, string $appName): array
    {
        return [
            // While e-mail is off, nothing leaves the server even if a message is sent by mistake.
            'default' => $setting('SMTP_ENABLED', false) ? 'smtp' : 'array',
            'mailers' => [
                'smtp' => [
                    'transport' => 'smtp',
                    'scheme' => $setting('SMTP_ENCRYPTION', 'tls') === 'ssl' ? 'smtps' : 'smtp',
                    'host' => $setting('SMTP_HOST'),
                    'port' => (int) $setting('SMTP_PORT', 587),
                    'username' => $setting('SMTP_USERNAME'),
                    'password' => $setting('SMTP_PASSWORD'),
                    'require_tls' => true,
                    'timeout' => 10,
                ],
                'array' => ['transport' => 'array'],
            ],
            'from' => ['address' => $setting('MAIL_FROM', 'no-reply@example.invalid'), 'name' => $setting('APP_NAME', $appName)],
        ];
    }
}
