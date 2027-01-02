<?php

declare(strict_types=1);

namespace Trawis\Base\Cron;

use Illuminate\Support\Facades\File;
use Trawis\Base\Accounts\AccountLinks;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Backup\Backup;

/** Deletes what the base no longer needs. Runs in every app that uses the cron plugin. */
final class Housekeeping extends Task
{
    public function name(): string
    {
        return 'housekeeping';
    }

    public function label(): string
    {
        return (string) __('base::cron.housekeeping');
    }

    public function everyMinutes(): int
    {
        return 60;
    }

    public function run(): ?string
    {
        $plugins = (array) config('base.plugins');
        if (in_array('accounts', $plugins, true)) {
            app(AccountLinks::class)->prune();
        }
        if (in_array('audit', $plugins, true)) {
            app(Audit::class)->prune();
        }
        if (in_array('backup', $plugins, true)) {
            Backup::prune();
        }
        $this->expiredCache();

        return null;
    }

    /** Laravel's file cache deletes an expired entry only when its key is read again, so limits derived from visitors' addresses would stay on the disk. */
    private function expiredCache(): void
    {
        $path = config('cache.stores.file.path');
        if (config('cache.default') !== 'file' || ! is_string($path) || ! is_dir($path)) {
            return;
        }
        foreach (File::allFiles($path) as $file) {
            $expires = @file_get_contents($file->getPathname(), false, null, 0, 10);
            if (is_string($expires) && ctype_digit($expires) && (int) $expires <= now()->timestamp) {
                @unlink($file->getPathname());
            }
        }
    }
}
