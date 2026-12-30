<?php

declare(strict_types=1);

namespace Trawis\Base\Cron;

final class TaskResult
{
    public function __construct(public readonly string $task, public readonly ?string $output = null, public readonly ?TaskFailure $failure = null) {}

    public function exitCode(): int
    {
        return $this->failure?->exitCode() ?? 0;
    }
}
