<?php

declare(strict_types=1);

namespace Trawis\Base\Backup;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

/** A section of the status page, so the same people may use it. */
final class BackupPlugin extends ServiceProvider
{
    public function boot(Router $router): void
    {
        if (! config('base.status.layout') || array_diff(['accounts', 'status'], (array) config('base.plugins')) !== []) {
            return;
        }
        $router->post(config('base.status.path').'/backup', BackupController::class)
            ->middleware([...(array) config('base.status.middleware'), 'throttle:5,15,base-backup:'])->name('base.backup');
    }
}
