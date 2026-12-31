<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Fixtures;

use Closure;
use Trawis\Base\Cron\Task;

/** Two tasks whose work the test decides. */
abstract class Tasks extends Task
{
    /** @var array<string, Closure(): ?string> */
    public static array $work = [];

    public static bool $enabled = true;

    public function label(): string
    {
        return 'Zadatak '.$this->name();
    }

    public function run(): ?string
    {
        return (self::$work[$this->name()] ?? static fn (): ?string => null)();
    }
}
