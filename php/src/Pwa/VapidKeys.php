<?php

declare(strict_types=1);

namespace Trawis\Base\Pwa;

use RuntimeException;

/** The key pair that identifies the app to push services. Created once; new keys would end every subscription. Needs no framework. */
final class VapidKeys
{
    /** @return array{VAPID_PUBLIC_KEY: string, VAPID_PRIVATE_KEY: string, VAPID_SUBJECT: string} */
    public static function environment(string $email): array
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $details = $key === false ? false : openssl_pkey_get_details($key);
        $point = is_array($details) ? ($details['ec'] ?? []) : [];
        $part = static function (string $name) use ($point): string {
            $value = $point[$name] ?? null;
            if (! is_string($value) || $value === '' || strlen($value) > 32) {
                throw new RuntimeException('VAPID key generation failed.');
            }

            return str_pad($value, 32, "\0", STR_PAD_LEFT);
        };
        $encode = static fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');

        return ['VAPID_PUBLIC_KEY' => $encode("\x04".$part('x').$part('y')), 'VAPID_PRIVATE_KEY' => $encode($part('d')), 'VAPID_SUBJECT' => 'mailto:'.$email];
    }

    /** For the installer's final check. */
    public static function valid(mixed $public, mixed $private, mixed $subject): bool
    {
        return is_string($public) && preg_match('/^[A-Za-z0-9_-]{87}=?$/D', $public)
            && is_string($private) && preg_match('/^[A-Za-z0-9_-]{43}=?$/D', $private)
            && is_string($subject) && (str_starts_with($subject, 'mailto:') ? filter_var(substr($subject, 7), FILTER_VALIDATE_EMAIL) : str_starts_with($subject, 'https://') && filter_var($subject, FILTER_VALIDATE_URL));
    }
}
