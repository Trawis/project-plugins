<?php

declare(strict_types=1);

namespace Trawis\Base\Cron;

use JsonException;
use PDOException;
use Throwable;

/** One piece of scheduled work. The app lists its tasks under "cron.tasks" in config/base.php, in the order in which they run. */
abstract class Task
{
    /** Lower-case letters and underscores. The state is stored under this name, so it must not change. */
    abstract public function name(): string;

    /** For administrators, in their language. */
    abstract public function label(): string;

    /** @return string|null a line for the output of cron */
    abstract public function run(): ?string;

    public function everyMinutes(): int
    {
        return 1;
    }

    /** Without a run for this long, the task is late. */
    public function lateAfterMinutes(): int
    {
        return 5 + 2 * $this->everyMinutes();
    }

    /** After this time another run may start, even if this one never ended. */
    public function longestMinutes(): int
    {
        return 10;
    }

    public function enabled(): bool
    {
        return true;
    }

    /** For the output of cron, which only the owner of the hosting reads. */
    public function outputName(): string
    {
        return ucfirst(str_replace('_', ' ', $this->name()));
    }

    public function failure(Throwable $error): TaskFailure
    {
        return match (true) {
            $error instanceof PDOException => TaskFailure::Database,
            $error instanceof JsonException => TaskFailure::Data,
            is_a($error, 'Http\Discovery\Exception\NotFoundException') => TaskFailure::HttpClient,
            default => TaskFailure::Other,
        };
    }
}
