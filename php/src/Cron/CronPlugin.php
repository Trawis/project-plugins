<?php

declare(strict_types=1);

namespace Trawis\Base\Cron;

use Illuminate\Support\ServiceProvider;

final class CronPlugin extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__, 2).'/database/migrations/cron');
    }
}
