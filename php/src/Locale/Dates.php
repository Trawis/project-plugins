<?php

declare(strict_types=1);

namespace Trawis\Base\Locale;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Throwable;

/**
 * Writes dates in the chosen language and in the app's time zone. A value that is not a real date becomes a dash,
 * so that a wrong record never shows a wrong day.
 */
final class Dates
{
    public static function date(mixed $value): string
    {
        $text = self::text($value);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $text) ? DateTimeImmutable::createFromFormat('!Y-m-d', $text) : false;

        return $date !== false && $date->format('Y-m-d') === $text ? $date->format(self::format('date')) : self::format('none');
    }

    public static function month(mixed $value): string
    {
        $text = self::text($value);
        $date = preg_match('/^\d{4}-\d{2}(?:-01)?$/D', $text) ? DateTimeImmutable::createFromFormat('!Y-m', substr($text, 0, 7)) : false;

        return $date !== false && $date->format('Y-m') === substr($text, 0, 7) ? $date->format(self::format('month')) : self::format('none');
    }

    /** Without an offset, the text is read in the zone in which the app stores times (app.timezone). */
    public static function dateTime(mixed $value): string
    {
        return self::instant($value, 'date_time');
    }

    /** The day of a stored time as people see it: 23:30 UTC is already the next day in Croatia. */
    public static function day(mixed $value): string
    {
        return self::instant($value, 'date');
    }

    private static function instant(mixed $value, string $format): string
    {
        $text = self::text($value);
        if ($text === '' || (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/', $text, $m)
            && (! checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || (int) ($m[4] ?? 0) > 23 || (int) ($m[5] ?? 0) > 59 || (int) ($m[6] ?? 0) > 59))) {
            return self::format('none');
        }
        try {
            return (new DateTimeImmutable($text, new DateTimeZone((string) config('app.timezone'))))
                ->setTimezone(new DateTimeZone((string) config('base.locale.timezone')))->format(self::format($format));
        } catch (Throwable) {
            return self::format('none');
        }
    }

    private static function format(string $name): string
    {
        return (string) __('base::dates.'.$name);
    }

    private static function text(mixed $value): string
    {
        return $value instanceof DateTimeInterface ? $value->format(DateTimeInterface::ATOM) : (is_string($value) ? trim($value) : '');
    }
}
