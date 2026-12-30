<?php

declare(strict_types=1);

namespace Trawis\Base\Audit;

use Illuminate\Support\ServiceProvider;

final class AuditPlugin extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__, 2).'/database/migrations/audit');
    }
}
