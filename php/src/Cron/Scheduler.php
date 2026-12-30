<?php

declare(strict_types=1);

namespace Trawis\Base\Cron;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/** Runs the tasks that are due and remembers how each one went. */
class Scheduler
{
    /** @return array<string, Task> */
    public function tasks(): array
    {
        $tasks = [];
        foreach ([...(array) config('base.cron.tasks'), Housekeeping::class] as $class) {
            $task = app($class);
            if (! $task instanceof Task || ! preg_match('/^[a-z][a-z_]{1,39}$/D', $task->name())) {
                throw new InvalidArgumentException('Invalid task in config/base.php: '.$class.'.');
            }
            $tasks[$task->name()] = $task;
        }

        return $tasks;
    }

    /**
     * @param  list<string>|null  $only  names of tasks, for apps that also do some work without cron
     * @return list<TaskResult> one for each task that was due and ran
     */
    public function run(?array $only = null): array
    {
        $states = $this->rows();
        $results = [];
        foreach ($this->tasks() as $name => $task) {
            if ($only !== null && ! in_array($name, $only, true)) {
                continue;
            }
            $started = $this->time($states[$name]['started_at'] ?? null);
            // Cron starts a few seconds earlier or later every time.
            if ($started === null || $started->lte(now('UTC')->subSeconds(60 * $task->everyMinutes() - 20))) {
                $results[] = $this->runOne($name);
            }
        }

        return array_values(array_filter($results));
    }

    /** Runs one task now. Null when it is switched off or its earlier run hasn't ended. */
    public function runOne(string $name): ?TaskResult
    {
        $task = $this->tasks()[$name] ?? throw new InvalidArgumentException('Unknown task: '.$name.'.');
        if (! $task->enabled()) {
            return null;
        }
        $lock = Cache::lock('base-task:'.$name, 60 * $task->longestMinutes());
        if (! $lock->get()) {
            return null;
        }
        try {
            $this->remember($name, ['started_at' => now('UTC')->toDateTimeString()]);
            $output = $task->run();
            $now = now('UTC')->toDateTimeString();
            $this->remember($name, ['finished_at' => $now, 'succeeded_at' => $now, 'failure' => null]);

            return new TaskResult($name, $output);
        } catch (Throwable $error) {
            $expected = $error instanceof TaskFailed;
            $expected || report($error);
            $failure = $task->failure($error);
            try {
                $this->remember($name, ['finished_at' => now('UTC')->toDateTimeString(), 'failure' => $failure->value]);
            } catch (Throwable) {
                // Without a database there is nowhere to remember it; the exit code and the log still tell.
            }

            return new TaskResult($name, $expected ? $error->getMessage() : $failure->output($task->outputName()), $failure);
        } finally {
            $lock->release();
        }
    }

    /** @return array<string, array{label: string, state: TaskState, started_at: ?Carbon, succeeded_at: ?Carbon, failure: ?string}> */
    public function states(): array
    {
        $rows = $this->rows();
        $states = [];
        foreach ($this->tasks() as $name => $task) {
            $row = $rows[$name] ?? [];
            $started = $this->time($row['started_at'] ?? null);
            $finished = $this->time($row['finished_at'] ?? null);
            $states[$name] = [
                'label' => $task->label(),
                'state' => match (true) {
                    ! $task->enabled() => TaskState::Off,
                    $started === null => TaskState::Never,
                    $started->lte(now('UTC')->subMinutes($task->lateAfterMinutes())) => TaskState::Late,
                    $finished === null || $finished->lt($started) => TaskState::Running,
                    ($row['failure'] ?? null) !== null => TaskState::Failed,
                    default => TaskState::Ok,
                },
                'started_at' => $started,
                'succeeded_at' => $this->time($row['succeeded_at'] ?? null),
                'failure' => $row['failure'] ?? null,
            ];
        }

        return $states;
    }

    /** @return array<string, array<string, ?string>> */
    private function rows(): array
    {
        return DB::table('base_tasks')->get()->mapWithKeys(static fn (mixed $row): array => [((array) $row)['name'] => (array) $row])->all();
    }

    /** @param  array<string, ?string>  $values */
    private function remember(string $name, array $values): void
    {
        DB::table('base_tasks')->updateOrInsert(['name' => $name], $values);
    }

    private function time(?string $value): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value, 'UTC');
    }
}
