<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Trawis\Base\Accounts\Accounts;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Status\RecentErrors;
use Trawis\Base\Tests\Fixtures\OftenTask;
use Trawis\Base\Tests\Fixtures\OldData;
use Trawis\Base\Tests\Fixtures\Person;
use Trawis\Base\Tests\TestCase;

final class StatusTest extends TestCase
{
    use RefreshDatabase;

    protected array $base = ['plugins' => ['accounts', 'audit', 'cron', 'mail', 'status'], 'accounts' => ['model' => Person::class], 'cron' => ['tasks' => [OftenTask::class]], 'status' => ['layout' => 'plain']];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['view']->getFinder()->addLocation(dirname(__DIR__).'/Fixtures/views');
        $this->app->setLocale('hr');
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->app->useStoragePath(sys_get_temp_dir().'/base-status-'.getmypid());
        @mkdir(storage_path('logs'), 0700, true);
        array_map(unlink(...), glob(storage_path('logs/*')) ?: []);
    }

    private function log(string $text): void
    {
        file_put_contents(storage_path('logs/laravel-2027-03-01.log'), $text, FILE_APPEND);
    }

    public function test_the_page_says_what_needs_attention(): void
    {
        config(['base.status.warnings' => OldData::class]);
        $this->get('/admin/status')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Zadatak „Zadatak often_task” još se nije pokrenuo.')->assertSee('Podaci su stari. Preuzmite nove.')
            ->assertSee('data-task="housekeeping" data-state="never"', false)->assertSee('U zapisniku nema pogrešaka.')->assertSee('Slanje e-pošte nije uključeno')->assertSee(PHP_VERSION);
    }

    public function test_the_health_check_needs_no_sign_in_and_says_nothing_else(): void
    {
        $this->get('/health')->assertOk()->assertExactJson(['status' => 'ok'])->assertCookieMissing('laravel_session');
        $working = config('database.default');
        config(['database.default' => 'broken', 'database.connections.broken' => ['driver' => 'sqlite', 'database' => '/nowhere/secret.sqlite']]);
        $this->get('/health')->assertServiceUnavailable()->assertExactJson(['status' => 'error']);
        config(['database.default' => $working]);
    }

    public function test_equal_errors_are_shown_once_with_their_place(): void
    {
        $error = "[2027-03-01 10:00:0%d] production.ERROR: Row 'Ana Anić' failed {\"exception\":\"[object] (RuntimeException(code: 0): Row 'Ana Anić' failed at /home/user/site/app/Domain/Import.php:12)\n[stacktrace]\n#0 /home/user/site/x.php\n\"}\n";
        $this->log("[2027-03-01 09:00:00] production.WARNING: Only a warning\n[2027-03-01 09:30:00] production.CRITICAL: Older\n".sprintf($error, 1).sprintf($error, 2));
        $latest = (new RecentErrors)->latest();
        self::assertSame([['Row […] failed', 'RuntimeException, Import.php:12', 2, '2027-03-01 10:00:02'], ['Older', '', 1, '2027-03-01 09:30:00']], array_map(static fn (array $entry): array => [$entry['message'], $entry['place'], $entry['count'], $entry['at']->toDateTimeString()], $latest));
        $this->get('/admin/status')->assertSee('RuntimeException, Import.php:12')->assertDontSee('Anić');
    }

    /** @return array<string, array{string, string}> */
    public static function values(): array
    {
        return [
            'address' => ['Mail to ana.anic+x@example.test refused', 'Mail to […] refused'],
            'link' => ['Client error: GET https://api.example.test/v1?key=abc resulted in 403', 'Client error: GET […] resulted in 403'],
            'network' => ['From 192.0.2.17 and 2001:db8::1 at 10:20:30', 'From […] and […] at 10:20:30'],
            'path' => ['file_get_contents(/home/ana/site/storage/x.json): Failed', 'file_get_contents(x.json): Failed'],
            'code' => ['Token 3f2b1c9d8e7a6b5c4d3e2f1a refused, code 12345678', 'Token […] refused, code […]'],
            'plain' => ['Undefined array key 3 in line 120', 'Undefined array key 3 in line 120'],
        ];
    }

    #[DataProvider('values')]
    public function test_values_are_hidden(string $text, string $expected): void
    {
        self::assertSame($expected, RecentErrors::withoutValues($text));
    }

    public function test_the_change_log_names_people_and_actions(): void
    {
        DB::statement('CREATE TABLE people (id varchar(36), email varchar(100), password_hash varchar(255), is_active int)');
        DB::table('people')->insert([['id' => 'a', 'email' => 'ana@example.test'], ['id' => 'i', 'email' => 'ivo@example.test']]);
        $this->app['translator']->addLines(['audit.note_hide' => 'Skrivanje bilješke'], 'hr');
        (new Audit)->record('note.hide', 'note', '7', ['name' => 'Bilješka 7'], 'a', 'i');
        (new Audit)->record('password.set', 'account', 'i', [], 'gone');
        $this->get('/admin/status')->assertOk()->assertSeeInOrder(['#gone', 'Postavljanje lozinke drugom računu', 'ivo@example.test', 'ana@example.test → ivo@example.test', 'Skrivanje bilješke', 'Bilješka 7']);
    }

    public function test_equal_entries_in_a_row_are_shown_once(): void
    {
        DB::statement('CREATE TABLE people (id varchar(36), email varchar(100), password_hash varchar(255), is_active int)');
        (new Audit)->record('password.set', 'account', 'b');
        foreach (range(1, 120) as $ignored) {
            (new Audit)->record('sign_in.refused', 'account', 'a');
        }
        $page = (string) $this->get('/admin/status')->assertOk()->assertSeeInOrder(['Neuspjela prijava', '(120×)', 'Postavljanje lozinke drugom računu'])->getContent();
        self::assertSame(1, substr_count($page, 'Neuspjela prijava'));
    }

    public function test_the_test_message_goes_only_to_the_signed_in_administrator(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => ['transport' => 'array', 'host' => 'smtp.example.test', 'port' => 587, 'username' => 'u', 'password' => 'p'], 'mail.from.address' => 'noreply@example.test']);
        $this->post('/admin/status/mail', ['to' => 'other@example.test'])->assertRedirect('/admin/status')->assertSessionHas('problem');
        self::assertCount(0, Mail::mailer('smtp')->getSymfonyTransport()->messages());
        DB::statement('CREATE TABLE people (id varchar(36), email varchar(100), password_hash varchar(255), active int)');
        DB::table('people')->insert(['id' => 'a', 'email' => 'ana@example.test', 'password_hash' => 'x', 'active' => 1]);
        $this->app->make(Accounts::class)->signIn(Person::query()->firstOrFail());
        $this->post('/admin/status/mail', ['to' => 'other@example.test'])->assertRedirect('/admin/status')->assertSessionHas('message');
        $sent = Mail::mailer('smtp')->getSymfonyTransport()->messages();
        self::assertSame(['ana@example.test'], $sent->map(static fn ($message): string => $message->getOriginalMessage()->getTo()[0]->getAddress())->all());
        $this->get('/admin/status')->assertSee('Pošalji probnu poruku')->assertSee('action="/admin/status/mail"', false);
    }
}
