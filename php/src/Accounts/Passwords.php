<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Illuminate\Support\Facades\Hash;

final class Passwords
{
    /** @return string the hash to store */
    public static function hash(#[\SensitiveParameter] mixed $password, #[\SensitiveParameter] mixed $confirmation): string
    {
        // Bcrypt reads only 72 bytes. A longer password is refused instead of being cut silently.
        if (! is_string($password) || $password !== $confirmation || strlen($password) > 72 || str_contains($password, "\0")
            || ! mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') < 8) {
            throw PasswordRefused::rules();
        }

        return Hash::make($password);
    }

    public static function matches(#[\SensitiveParameter] string $password, ?string $hash): bool
    {
        // An unknown account takes as long as a known one, so the time of the answer gives nothing away.
        $known = is_string($hash) && $hash !== '';
        $valid = password_verify($password, $known ? $hash : '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

        return $known && $valid && strlen($password) <= 72 && ! str_contains($password, "\0");
    }
}
