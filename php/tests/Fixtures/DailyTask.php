<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Fixtures;

final class DailyTask extends Tasks
{
    public function name(): string
    {
        return 'daily_task';
    }

    public function everyMinutes(): int
    {
        return 1440;
    }

    public function enabled(): bool
    {
        return self::$enabled;
    }
}
