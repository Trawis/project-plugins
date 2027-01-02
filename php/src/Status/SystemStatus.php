<?php

declare(strict_types=1);

namespace Trawis\Base\Status;

use Composer\InstalledVersions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Trawis\Base\Cron\Scheduler;
use Trawis\Base\Cron\TaskState;
use Trawis\Base\Http\TrustedProxies;
use Trawis\Base\Mail\MailFailure;
use Trawis\Base\Mail\TextMail;

/** Everything on the status page that doesn't depend on the app. */
class SystemStatus
{
    public function uses(string $plugin): bool
    {
        return in_array($plugin, (array) config('base.plugins'), true);
    }

    /** @return array<string, string> */
    public function versions(): array
    {
        $file = base_path('VERSION');
        $base = InstalledVersions::isInstalled('trawis/php-base') ? InstalledVersions::getPrettyVersion('trawis/php-base').' ('.substr((string) InstalledVersions::getReference('trawis/php-base'), 0, 7).')' : '';

        return array_filter([
            'app' => is_readable($file) ? trim((string) file_get_contents($file)) : '',
            'base' => $base,
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
            'database' => $this->database(),
        ]);
    }

    /** @return array<string, array{label: string, state: TaskState, started_at: ?Carbon, succeeded_at: ?Carbon, failure: ?string}> */
    public function tasks(): array
    {
        return $this->uses('cron') ? app(Scheduler::class)->states() : [];
    }

    /** @return list<string> */
    public function warnings(): array
    {
        $warnings = [];
        foreach ($this->tasks() as $task) {
            if ($task['state']->needsAttention()) {
                $warnings[] = (string) __('base::status.warning.task_'.$task['state']->value, ['task' => $task['label']]);
            }
        }
        if (config('app.debug')) {
            $warnings[] = (string) __('base::status.warning.debug');
        }
        if ($this->uses('mail') && app(TextMail::class)->settingsProblem() === MailFailure::Settings) {
            $warnings[] = (string) __('base::status.warning.mail');
        }
        if (config('base.pwa.push.enabled') && ! extension_loaded('gmp') && ! extension_loaded('bcmath')) {
            $warnings[] = (string) __('base::status.warning.push_math');
        }
        $proxy = $this->uses('http') ? TrustedProxies::mistaken(request()) : null;
        if ($proxy !== null) {
            $warnings[] = (string) __('base::status.warning.proxy', ['address' => $proxy]);
        }
        $free = function_exists('disk_free_space') ? @disk_free_space(storage_path()) : false;
        if (is_float($free) && $free < 100 * 1024 * 1024) {
            $warnings[] = (string) __('base::status.warning.disk', ['size' => (int) ($free / 1024 / 1024)]);
        }
        $app = config('base.status.warnings');
        if (is_string($app) && is_a($app, Warnings::class, true)) {
            array_push($warnings, ...app($app)->warnings());
        }

        return $warnings;
    }

    private function database(): string
    {
        $connection = DB::connection();
        $version = (string) $connection->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION);

        return $connection->getDriverName() === 'sqlite' ? 'SQLite '.$version : (str_contains($version, 'MariaDB') ? 'MariaDB ' : 'MySQL ').preg_replace('/^(?:5\.5\.5-)?([\d.]+).*/', '$1', $version);
    }
}
