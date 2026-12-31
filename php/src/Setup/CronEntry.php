<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application;
use Throwable;
use Trawis\Base\Cron\Scheduler;
use Trawis\Base\Cron\TaskFailure;

/** What cron starts. Explains the most common mistakes on shared hosting before it loads anything. */
final class CronEntry
{
    public function __construct(private readonly AppInstall $app) {}

    /**
     * @param  string|null  $task  only this task, for an app whose cron entries start one task each; null for every task that is due
     * @param  string  $name  how the output calls it
     * @return int the exit code
     */
    public function run(?string $task = null, string $name = 'Scheduled tasks'): int
    {
        if (PHP_SAPI !== 'cli') {
            http_response_code(404);

            return 1;
        }
        if (version_compare(PHP_VERSION, '8.3.0', '<')) {
            return $this->say($name.' failed: the cron PHP binary must be PHP 8.3 or newer (found '.PHP_VERSION.').', 1);
        }
        if (! $this->app->installation->complete()) {
            return $this->say($name.' failed: vendor/autoload.php is missing; upload the complete release package.', 1);
        }
        try {
            $lock = $this->app->installation->lock(LOCK_SH);
        } catch (SetupProblem) {
            return $this->notReady($task, $name);
        }
        try {
            $mode = $this->app->installation->state()->mode;
            if ($mode === SetupMode::Recovery) {
                return $this->say($name.' failed: .env is missing or incomplete in the application root.', 5);
            }
            if ($mode !== SetupMode::Ready) {
                return $this->notReady($task, $name);
            }
            require_once $this->app->installation->path('vendor/autoload.php');
            /** @var Application $laravel */
            $laravel = require $this->app->installation->path('bootstrap/app.php');
            $laravel->make(Kernel::class)->bootstrap();
            $scheduler = $laravel->make(Scheduler::class);
            // An app with one entry per task has no other place for the clean-up.
            $results = $task === null ? $scheduler->run() : [...array_filter([$scheduler->runOne($task)]), ...$scheduler->run(['housekeeping'])];
        } catch (Throwable $error) {
            $failure = $error instanceof \PDOException ? TaskFailure::Database : TaskFailure::Other;
            error_log($name.' failed: '.$error::class.' at '.basename($error->getFile()).':'.$error->getLine());

            return $this->say($failure->output($name), $failure->exitCode());
        } finally {
            $this->app->installation->unlock($lock);
        }
        $code = 0;
        foreach ($results as $result) {
            if ($result->output !== null) {
                fwrite($result->failure === null ? STDOUT : STDERR, $result->output."\n");
            }
            $code = max($code, $result->exitCode());
        }

        return $code;
    }

    /** One entry for all tasks waits silently: cron would otherwise send an e-mail every minute of an upgrade. */
    private function notReady(?string $task, string $name): int
    {
        return $task === null ? 0 : $this->say($name.' skipped: installation or upgrade is not finished (or a deployment is running).', 6);
    }

    private function say(string $text, int $code): int
    {
        fwrite(STDERR, $text."\n");

        return $code;
    }
}
