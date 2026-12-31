<?php

declare(strict_types=1);

namespace Trawis\Base\Cron;

enum TaskState: string
{
    case Off = 'off';
    case Never = 'never';
    case Running = 'running';
    case Late = 'late';
    case Failed = 'failed';
    case Ok = 'ok';

    public function needsAttention(): bool
    {
        return in_array($this, [self::Never, self::Late, self::Failed], true);
    }

    public function text(): string
    {
        return (string) __('base::cron.state.'.$this->value);
    }
}
