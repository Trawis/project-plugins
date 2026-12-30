<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Fixtures;

final class OftenTask extends Tasks
{
    public function name(): string
    {
        return 'often_task';
    }
}
