<?php

declare(strict_types=1);

namespace Trawis\Base\Locale;

/** For tests: every language has the same texts, the same placeholders and all its plural forms. */
final class TextCheck
{
    /** How many forms a counted text has, in Laravel's order. */
    private const PLURALS = ['hr' => 3, 'en' => 2];

    /** @return list<string> one line per problem; empty when the folder is complete */
    public static function problems(string $folder): array
    {
        $texts = [];
        foreach (array_keys(self::PLURALS) as $language) {
            foreach (glob($folder.'/'.$language.'/*.php') ?: [] as $file) {
                $texts[$language][basename($file, '.php')] = self::flat((array) require $file);
            }
        }
        $problems = [];
        foreach ($texts as $language => $groups) {
            foreach ($groups as $group => $lines) {
                foreach ($lines as $key => $line) {
                    $problems = [...$problems, ...self::line($language, $group.'.'.$key, $line)];
                    foreach (array_keys($texts) as $other) {
                        $same = $texts[$other][$group][$key] ?? null;
                        if ($same === null) {
                            $problems[] = "{$other}: missing {$group}.{$key}";
                        } elseif ($language < $other && self::placeholders($line) !== self::placeholders($same)) {
                            $problems[] = "{$group}.{$key}: {$language} and {$other} use different placeholders";
                        }
                    }
                }
            }
        }

        return array_values(array_unique($problems));
    }

    /**
     * Compares the texts with the code: keys that don't exist, and texts that nothing uses. Keys put together
     * from parts, such as "ui.reasons.".$reason, count for every text that starts the same way.
     *
     * @param  list<string>  $files  PHP, Blade and JavaScript files
     * @param  list<string>  $groups  groups that only this code uses, for example ['ui']
     * @return list<string> one line per problem
     */
    public static function usage(string $folder, string $language, array $files, array $groups): array
    {
        $texts = [];
        foreach ($groups as $group) {
            foreach (self::flat((array) require "{$folder}/{$language}/{$group}.php") as $key => $line) {
                $texts[$group.'.'.$key] = false;
            }
        }
        $problems = [];
        foreach ($files as $file) {
            preg_match_all('/([\'"`])((?:'.implode('|', array_map(preg_quote(...), $groups)).')\.[A-Za-z0-9_.-]*)(\1|\{|\$)/', (string) file_get_contents($file), $found, PREG_SET_ORDER);
            foreach ($found as [, $quote, $key, $end]) {
                // Names of files, such as "ui.css", look the same.
                if (in_array(pathinfo($key, PATHINFO_EXTENSION), ['css', 'js', 'json', 'php'], true)) {
                    continue;
                }
                $whole = $end === $quote && ! str_ends_with($key, '.');
                $matches = array_filter(array_keys($texts), static fn (string $text): bool => $whole ? $text === $key || str_starts_with($text, $key.'.') : str_starts_with($text, $key));
                if ($matches === []) {
                    $problems[] = basename($file).": unknown text {$key}";
                }
                foreach ($matches as $match) {
                    $texts[$match] = true;
                }
            }
        }
        foreach (array_keys($texts, false, true) as $unused) {
            $problems[] = "unused text {$unused}";
        }

        return array_values(array_unique($problems));
    }

    /** @return list<string> */
    private static function line(string $language, string $key, string $line): array
    {
        if (trim($line) === '') {
            return ["{$language}: empty {$key}"];
        }
        $forms = substr_count($line, '|') + 1;
        // The page's script knows only plain forms, not Laravel's ranges such as {0} or [2,*].
        if (preg_match('/(?:^|\|)[{\[]/', $line)) {
            return ["{$language}: {$key} uses a range instead of plural forms"];
        }

        return $forms > 1 && $forms !== self::PLURALS[$language] ? ["{$language}: {$key} has {$forms} plural forms instead of ".self::PLURALS[$language]] : [];
    }

    /** @return list<string> */
    private static function placeholders(string $line): array
    {
        preg_match_all('/:([a-z_]+)/', $line, $matches);
        $names = array_values(array_unique($matches[1]));
        sort($names);

        return $names;
    }

    /**
     * @param  array<array-key, mixed>  $lines
     * @return array<string, string>
     */
    private static function flat(array $lines, string $prefix = ''): array
    {
        $flat = [];
        foreach ($lines as $key => $line) {
            $flat += is_array($line) ? self::flat($line, $prefix.$key.'.') : [$prefix.$key => (string) $line];
        }

        return $flat;
    }
}
