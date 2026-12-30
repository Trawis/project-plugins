<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use JsonException;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;
use Trawis\Base\Cron\Scheduler;
use Trawis\Base\Cron\TaskFailed;
use Trawis\Base\Cron\TaskFailure;
use Trawis\Base\Tests\Fixtures\DailyTask;
use Trawis\Base\Tests\Fixtures\OftenTask;
use Trawis\Base\Tests\Fixtures\Tasks;
use Trawis\Base\Tests\TestCase;

final class CronTest extends TestCase
{
    use RefreshDatabase;

    protected array $base = ['plugins' => ['accounts', 'audit', 'cron'], 'cron' => ['tasks' => [DailyTask::class, OftenTask::class]]];

    protected function setUp(): void
    {
        parent::setUp();
        Tasks::$work = [];
        Tasks::$enabled = true;
        $this->travelTo('2027-03-01 10:00:00');
    }

    /** @return list<string> */
    private function ran(): array
    {
        return array_column((new Scheduler)->run(), 'task');
    }

    private function state(string $task): string
    {
        return (new Scheduler)->states()[$task]['state']->value;
    }

    public function test_each_task_runs_as_often_as_it_should(): void
    {
        self::assertSame(['housekeeping'], array_column((new Scheduler)->run(['housekeeping']), 'task'));
        self::assertSame(['daily_task', 'often_task'], $this->ran());
        // Cron is never exact to the second.
        $this->travel(45)->seconds();
        self::assertSame(['often_task'], $this->ran());
        $this->travel(59)->minutes();
        self::assertSame(['often_task', 'housekeeping'], $this->ran());
        $this->travel(23)->hours();
        self::assertSame(['daily_task', 'often_task', 'housekeeping'], $this->ran());
    }

    public function test_a_failed_task_does_not_stop_the_others_and_is_remembered(): void
    {
        Tasks::$work = ['daily_task' => static fn () => throw new RuntimeException('secret'), 'often_task' => static fn (): string => 'Gotovo.'];
        [$daily, $often] = (new Scheduler)->run();
        self::assertSame([1, 'Daily task failed. Check the application log.', TaskFailure::Other], [$daily->exitCode(), $daily->output, $daily->failure]);
        self::assertSame([0, 'Gotovo.'], [$often->exitCode(), $often->output]);
        self::assertSame(['failed', 'ok'], [$this->state('daily_task'), $this->state('often_task')]);
        self::assertNull((new Scheduler)->states()['daily_task']['succeeded_at']);
        self::assertStringNotContainsString('secret', (string) json_encode(DB::table('base_tasks')->get()));
        Tasks::$work = ['daily_task' => static fn () => throw new TaskFailed('Izvor nije dostupan.')];
        self::assertSame('Izvor nije dostupan.', (new Scheduler)->runOne('daily_task')?->output);
        self::assertSame('failed', $this->state('daily_task'));
        Tasks::$work = [];
        (new Scheduler)->runOne('daily_task');
        self::assertSame('ok', $this->state('daily_task'));
    }

    public function test_administrators_see_tasks_that_are_late_off_or_never_ran(): void
    {
        self::assertSame('never', $this->state('often_task'));
        (new Scheduler)->run();
        $this->travel(6)->minutes();
        self::assertSame('ok', $this->state('often_task'));
        $this->travel(1)->minutes();
        self::assertSame(['late', 'ok'], [$this->state('often_task'), $this->state('daily_task')]);
        Tasks::$enabled = false;
        self::assertSame('off', $this->state('daily_task'));
        self::assertNull((new Scheduler)->runOne('daily_task'));
    }

    public function test_a_task_never_runs_twice_at_the_same_time(): void
    {
        $inside = [];
        Tasks::$work = ['often_task' => function () use (&$inside): ?string {
            $inside = [$this->state('often_task'), (new Scheduler)->runOne('often_task')];

            return null;
        }];
        (new Scheduler)->runOne('often_task');
        self::assertSame(['running', null], $inside);
        // A run that was killed blocks the next one only for a while.
        Cache::lock('base-task:often_task', 600)->get();
        self::assertNull((new Scheduler)->runOne('often_task'));
        $this->travel(11)->minutes();
        self::assertNotNull((new Scheduler)->runOne('often_task'));
    }

    /** @return array<string, array{Throwable, int, string}> */
    public static function failures(): array
    {
        return [
            'database' => [new PDOException('SQLSTATE[HY000] [1045] user@host'), 2, 'Often task failed: database unavailable.'],
            'data' => [new JsonException('Syntax error'), 4, 'Often task failed: stored data is invalid.'],
            'other' => [new RuntimeException('x'), 1, 'Often task failed. Check the application log.'],
        ];
    }

    #[DataProvider('failures')]
    public function test_the_exit_code_tells_the_kind_of_failure(Throwable $error, int $code, string $output): void
    {
        Tasks::$work = ['often_task' => static fn () => throw $error];
        $result = (new Scheduler)->runOne('often_task');
        self::assertSame([$code, $output], [$result?->exitCode(), $result?->output]);
    }

    public function test_housekeeping_deletes_expired_data_only(): void
    {
        config(['cache.default' => 'file', 'cache.stores.file.path' => $path = sys_get_temp_dir().'/base-cache-'.getmypid()]);
        Cache::store('file')->put('old', 'x', 60);
        Cache::store('file')->put('new', 'x', 7200);
        $link = static fn (string $purpose, string $token): array => ['account_id' => $token, 'purpose' => $purpose, 'token_hash' => $token, 'stamp' => '', 'expires_at' => '2027-03-01 10:30:00', 'created_at' => '2027-03-01 10:00:00'];
        DB::table('base_account_links')->insert([$link('recovery', 'a'), $link('invitation', 'b')]);
        $this->travel(1)->hours();
        (new Scheduler)->runOne('housekeeping');
        self::assertSame('x', Cache::store('file')->get('new'));
        self::assertCount(1, array_filter(glob($path.'/*/*/*') ?: [], static fn (string $file): bool => str_contains((string) file_get_contents($file), '"x"')));
        self::assertSame(['invitation'], DB::table('base_account_links')->pluck('purpose')->all());
        (new Filesystem)->deleteDirectory($path);
    }
}
