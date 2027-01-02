<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Remembers that an account has signed in from this browser. Such a browser has its own limit of attempts, so that
 * somebody who tries wrong passwords elsewhere can't lock the owner out. It never replaces the password.
 */
final class KnownBrowser
{
    private const MINUTES = 60 * 24 * 180;

    /** @return string|null the number of this browser; null when the account never signed in here */
    public static function number(Request $request, string $email): ?string
    {
        $value = $request->cookie(self::name($email));
        $parts = is_string($value) ? explode('.', $value) : [];

        return count($parts) === 2 && preg_match('/^[a-f0-9]{32}$/D', $parts[0]) && hash_equals(self::proof($parts[0], $email), $parts[1]) ? $parts[0] : null;
    }

    public static function remember(Request $request, string $email): void
    {
        $number = self::number($request, $email) ?? bin2hex(random_bytes(16));
        Cookie::queue(Cookie::make(self::name($email), $number.'.'.self::proof($number, $email), self::MINUTES, httpOnly: true, sameSite: 'lax'));
    }

    /** One cookie for each account, so that a shared computer knows everybody. The name gives no address away. */
    public static function name(string $email): string
    {
        return 'known-'.substr(self::proof('name', $email), 0, 16);
    }

    private static function proof(string $number, string $email): string
    {
        return hash_hmac('sha256', 'known-browser|'.$number.'|'.mb_strtolower(trim($email)), (string) config('app.key'));
    }
}
