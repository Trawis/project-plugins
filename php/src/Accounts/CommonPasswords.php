<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

/** Passwords that are tried first: much used ones, and ones that follow from the account. Needs no framework, so the installer can use it. */
final class CommonPasswords
{
    /** With a few digits or signs at the end these are as weak as without them. */
    private const WORDS = ['password', 'passwort', 'lozinka', 'mojalozinka', 'zaporka', 'mojazaporka', 'admin', 'administrator', 'korisnik', 'welcome', 'letmein', 'dobrodosli', 'dobrodošli',
        'qwerty', 'qwertz', 'qwertyuiop', 'qwertzuiop', 'asdfgh', 'asdfghjkl', 'yxcvbnm', 'zxcvbnm', 'abc', 'abcd', 'abcdef', 'hrvatska', 'zagreb', 'split', 'rijeka', 'osijek', 'dinamo', 'hajduk', 'ljubav', 'volimte', 'sunce', 'test', 'temp'];

    private const TAIL = 5;

    /** @param  string  ...$personal  what an attacker knows about the account, such as the e-mail address and the name of the app */
    public static function contains(#[\SensitiveParameter] string $password, string ...$personal): bool
    {
        $password = mb_strtolower($password, 'UTF-8');
        if (count(array_unique(mb_str_split($password, 1, 'UTF-8'))) < 4) {
            return true;
        }
        $list = (string) file_get_contents(dirname(__DIR__, 2).'/resources/common-passwords.txt');
        if (str_contains($list, "\n".substr(hash('sha256', $password), 0, 10)."\n")) {
            return true;
        }
        $words = self::WORDS;
        foreach ($personal as $value) {
            $value = mb_strtolower(trim($value), 'UTF-8');
            array_push($words, $value, explode('@', $value, 2)[0]);
        }
        $plain = self::plain($password);
        foreach ($words as $word) {
            $word = self::plain($word);
            if (mb_strlen($word) >= 3 && str_starts_with($plain, $word) && preg_match('/^[^\p{L}]{0,'.self::TAIL.'}$/u', mb_substr($plain, mb_strlen($word)))) {
                return true;
            }
        }

        return false;
    }

    /** Only letters and digits, so that "ana.horvat" and "anahorvat" are the same. */
    private static function plain(string $text): string
    {
        return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', $text);
    }
}
