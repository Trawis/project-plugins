<?php

declare(strict_types=1);

namespace Trawis\Base\Locale;

use DateTimeImmutable;
use InvalidArgumentException;

/** Public holidays under the Croatian law in force since 2020, with the addition of 3 May from 2025. */
final class CroatianHolidays
{
    private const FIXED = [
        '01-01' => 'new_year', '01-06' => 'epiphany', '05-01' => 'labour_day', '05-30' => 'statehood_day', '06-22' => 'anti_fascist_struggle_day',
        '08-05' => 'victory_day', '08-15' => 'assumption', '11-01' => 'all_saints_day', '11-18' => 'remembrance_day', '12-25' => 'christmas_day', '12-26' => 'st_stephen_day',
    ];

    /** @return array<string, list<string>> date => keys of the holidays on that day, in order of the date */
    public static function inYear(int $year): array
    {
        if ($year < 1 || $year > 9999) {
            throw new InvalidArgumentException('Invalid holiday year.');
        }
        $days = [];
        foreach (self::FIXED as $day => $key) {
            $days[sprintf('%04d-%s', $year, $day)][] = $key;
        }
        if ($year >= 2025) {
            $days[sprintf('%04d-05-03', $year)][] = 'children_war_victims_remembrance_day';
        }
        $easter = self::easter($year);
        foreach (['easter_sunday' => 0, 'easter_monday' => 1, 'corpus_christi' => 60] as $key => $after) {
            $days[$easter->modify("+{$after} days")->format('Y-m-d')][] = $key;
        }
        ksort($days);

        return $days;
    }

    /** @return array<string, list<string>> both dates included */
    public static function between(string $from, string $to): array
    {
        $first = DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        $last = DateTimeImmutable::createFromFormat('!Y-m-d', $to);
        if ($first === false || $last === false || $first->format('Y-m-d') !== $from || $last->format('Y-m-d') !== $to) {
            throw new InvalidArgumentException('Invalid holiday date.');
        }
        if ($first > $last) {
            throw new InvalidArgumentException('Holiday range is reversed.');
        }
        $days = [];
        for ($year = (int) $first->format('Y'); $year <= (int) $last->format('Y'); $year++) {
            $days += array_filter(self::inYear($year), static fn (string $date): bool => $date >= $from && $date <= $to, ARRAY_FILTER_USE_KEY);
        }

        return $days;
    }

    /** @param  list<string>  $keys  the names of one day, in the chosen language */
    public static function name(array $keys): string
    {
        $names = array_map(static fn (string $key): string => (string) __('base::holidays.'.$key), $keys);

        return (string) array_reduce($names, static fn (?string $all, string $name): string => $all === null ? $name : (string) __('base::holidays.and', ['first' => $all, 'second' => $name]));
    }

    /** Gregorian calendar, by the method of Meeus, Jones and Butcher. */
    private static function easter(int $year): DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $day = $h + $l - 7 * $m + 114;

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, intdiv($day, 31), $day % 31 + 1));
    }
}
