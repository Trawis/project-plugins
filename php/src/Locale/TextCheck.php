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
