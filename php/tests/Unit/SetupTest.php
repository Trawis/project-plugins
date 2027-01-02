<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Unit;

use Dotenv\Dotenv;
use Illuminate\Filesystem\Filesystem;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trawis\Base\Setup\Administrators;
use Trawis\Base\Setup\Installation;
use Trawis\Base\Setup\Installer;
use Trawis\Base\Setup\MovedFiles;
use Trawis\Base\Setup\SetupCode;
use Trawis\Base\Setup\SetupDatabase;
use Trawis\Base\Setup\SetupProblem;
use Trawis\Base\Setup\SetupTexts;
use Trawis\Base\Tests\Fixtures\FixtureInstall;

final class SetupTest extends TestCase
{
    private string $root;

    private Installation $files;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/base-setup-'.bin2hex(random_bytes(6));
        mkdir($this->root);
        $this->files = new Installation($this->root);
        $this->files->prepare();
        file_put_contents($this->root.'/VERSION', "2.0.0\n");
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);
    }

    /** @param  callable(): mixed  $work */
    private function assertProblem(string $key, callable $work): void
    {
        try {
            $work();
        } catch (SetupProblem $problem) {
            self::assertSame($key, $problem->key);

            return;
        }
        self::fail('Expected the problem "'.$key.'".');
    }

    private function people(?string $gate, int ...$admins): PDO
    {
        $database = new PDO('sqlite::memory:');
        $database->exec('CREATE TABLE people (email text, password_hash text, is_admin int)');
        $database->exec('CREATE TABLE admin_bootstrap (id int, completed_at text)');
        $database->prepare('INSERT INTO admin_bootstrap VALUES (1, ?)')->execute([$gate]);
        foreach ($admins as $number => $admin) {
            $database->prepare('INSERT INTO people VALUES (?, ?, ?)')->execute(['p'.$number.'@example.test', password_hash('dobra lozinka', PASSWORD_BCRYPT, ['cost' => 4]), $admin]);
        }

        return $database;
    }

    /** @return array<string, array{bool, ?string, ?string, string, bool}> .env, installed version, pending mark, mode, backup */
    public static function states(): array
    {
        return [
            'nothing yet' => [false, null, null, 'install', false],
            'first installation stopped' => [true, null, 'initial-install', 'adopt', false],
            'installed before the mark existed' => [true, null, null, 'adopt', true],
            'new version' => [true, '1.9.0', null, 'update', true],
            'upgrade stopped' => [true, '2.0.0', 'applying', 'repair', true],
            'older version uploaded' => [true, '2.0.1', null, 'downgrade', true],
            'settings are gone' => [false, '2.0.0', null, 'recovery', false],
            'ready' => [true, '2.0.0', null, 'ready', true],
            // The mark of a first installation never saves an installed app from the backup.
            'mark of a first installation later' => [true, '1.9.0', 'initial-install', 'update', true],
        ];
    }

    #[DataProvider('states')]
    public function test_the_files_tell_what_has_to_be_done(bool $env, ?string $installed, ?string $pending, string $mode, bool $backup): void
    {
        $env && file_put_contents($this->root.'/.env', "APP_NAME=x\n");
        $installed === null || file_put_contents($this->files->privatePath('installation.json'), json_encode(['version' => $installed, 'build' => 'source', 'applied_at' => 'x']));
        $pending === null || file_put_contents($this->files->privatePath('deployment.pending'), $pending."\n");
        $state = $this->files->state();
        self::assertSame([$mode, $backup], [$state->mode->value, $state->needsBackup()]);
    }

    public function test_another_build_of_the_same_version_is_an_update(): void
    {
        file_put_contents($this->root.'/.env', '');
        file_put_contents($this->files->privatePath('installation.json'), json_encode(['version' => '2.0.0', 'build' => 'source']));
        file_put_contents($this->root.'/BUILD_ID', str_repeat('a', 40));
        self::assertSame('update', $this->files->state()->mode->value);
    }

    public function test_damaged_marks_stop_everything(): void
    {
        file_put_contents($this->files->privatePath('installation.json'), '{"version":"2.0"}');
        $this->assertProblem('marker', $this->files->state(...));
        file_put_contents($this->root.'/VERSION', '2.0');
        $this->assertProblem('package', $this->files->state(...));
    }

    public function test_setup_waits_for_requests_and_for_the_last_ones_of_an_earlier_version(): void
    {
        $app = new FixtureInstall($this->files);
        $installer = new Installer($app, new SetupTexts('hr'));
        $request = $this->files->lock(LOCK_SH);
        $another = $this->files->lock(LOCK_SH);
        $visitor = ['url' => '', 'local' => true, 'address' => ''];
        $this->assertProblem('busy', static fn () => $installer->apply([], $visitor));
        $this->files->unlock($request);
        $this->files->unlock($another);
        mkdir($this->root.'/var');
        $old = fopen($this->root.'/var/old.lock', 'c+') ?: self::fail();
        flock($old, LOCK_SH);
        $this->assertProblem('busy', static fn () => $installer->apply([], $visitor));
        flock($old, LOCK_UN);
        $this->assertProblem('requirements', static fn () => $installer->apply([], $visitor));
        // The locks are free again after a problem.
        $this->files->unlock($this->files->lock(LOCK_EX));
    }

    public function test_the_first_visitor_becomes_administrator_only_in_an_empty_installation(): void
    {
        $administrators = new Administrators(new FixtureInstall($this->files));
        self::assertTrue($administrators->missing(new PDO('sqlite::memory:')));
        self::assertTrue($administrators->missing($this->people(null, 0)));
        self::assertFalse($administrators->missing($this->people('2027-01-01', 1)));
        $this->assertProblem('administrators', fn () => $administrators->missing($this->people('2027-01-01', 0)));
        $this->assertProblem('administrators', fn () => $administrators->missing($this->people(null, 1)));
    }

    public function test_attempts_are_limited_per_address(): void
    {
        $administrators = new Administrators(new FixtureInstall($this->files));
        $database = $this->people('2027-01-01', 1, 0);
        $this->assertProblem('sign_in', fn () => $administrators->signIn($database, 'p1@example.test', 'dobra lozinka', '192.0.2.1'));
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->assertProblem('sign_in', fn () => $administrators->signIn($database, 'p0@example.test', 'x', '192.0.2.2'));
        }
        $this->assertProblem('too_many', fn () => $administrators->signIn($database, 'p0@example.test', 'dobra lozinka', '192.0.2.2'));
        $administrators->signIn($database, ' P0@example.test ', 'dobra lozinka', '192.0.2.1');
        $stored = (string) file_get_contents($this->files->privatePath('setup-attempts.json'));
        self::assertStringNotContainsString('192.0.2', $stored);
        self::assertCount(1, json_decode($stored, true)['clients']);
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function wrongDetails(): array
    {
        return [
            'address' => [['admin_email' => 'ana'], 'email'],
            'name' => [['display_name' => "Ana\u{202E}"], 'person'],
            'short' => [['admin_password' => 'kratka', 'admin_confirmation' => 'kratka'], 'password'],
            'different' => [['admin_confirmation' => 'druga lozinka'], 'password'],
            'longer than bcrypt reads' => [['admin_password' => str_repeat('č', 37), 'admin_confirmation' => str_repeat('č', 37)], 'password'],
        ];
    }

    /** @param  array<string, string>  $change */
    #[DataProvider('wrongDetails')]
    public function test_the_first_administrator_is_checked_before_anything_is_saved(array $change, string $problem): void
    {
        $good = ['admin_email' => 'Ana@Example.test', 'admin_password' => 'dobra lozinka', 'admin_confirmation' => 'dobra lozinka', 'display_name' => ' Ana '];
        self::assertSame(['email' => 'ana@example.test', 'password' => 'dobra lozinka', 'name' => 'Ana'], Administrators::details($good));
        $this->assertProblem($problem, static fn () => Administrators::details($change + $good));
    }

    public function test_localhost_is_tried_over_tcp_but_never_after_a_refused_password(): void
    {
        $tried = [];
        $connect = static function (int $code) use (&$tried): \Closure {
            return static function (array $env) use ($code, &$tried): PDO {
                $tried[] = $env['DB_HOST'];
                if ($env['DB_HOST'] === 'localhost') {
                    $error = new PDOException('x');
                    $error->errorInfo = ['HY000', $code, 'x'];
                    throw $error;
                }

                return new PDO('sqlite::memory:');
            };
        };
        [$env] = SetupDatabase::first(['DB_CONNECTION' => 'mysql', 'DB_HOST' => 'localhost'], $connect(2002));
        self::assertSame(['127.0.0.1', ['localhost', '127.0.0.1']], [$env['DB_HOST'], $tried]);
        $tried = [];
        try {
            SetupDatabase::first(['DB_CONNECTION' => 'mysql', 'DB_HOST' => 'localhost'], $connect(1045));
            self::fail('A refused password was tried again.');
        } catch (PDOException $error) {
            self::assertSame(['database_sign_in', ['localhost']], [SetupDatabase::problem($error), $tried]);
        }
    }

    public function test_files_move_only_when_the_copy_is_the_same(): void
    {
        mkdir($this->root.'/var/logs/old', 0750, true);
        file_put_contents($this->root.'/var/app.key', 'key');
        chmod($this->root.'/var/app.key', 0600);
        file_put_contents($this->root.'/var/logs/old/a.log', 'a');
        file_put_contents($this->root.'/var/logs/b.log', 'b');
        $move = [$this->root.'/var/app.key' => $this->files->privatePath('app.key'), $this->root.'/var/logs' => $this->root.'/storage/logs', $this->root.'/var/missing' => $this->root.'/storage/missing'];
        // Something else is already there: nothing may be lost.
        file_put_contents($this->root.'/storage/logs/b.log', 'other');
        $this->assertProblem('move', static fn () => MovedFiles::move($move));
        self::assertFileExists($this->root.'/var/app.key');
        self::assertSame('other', file_get_contents($this->root.'/storage/logs/b.log'));
        // An interrupted move left a finished copy behind.
        file_put_contents($this->root.'/storage/logs/b.log', 'b');
        MovedFiles::move($move);
        MovedFiles::move($move);
        self::assertSame(['key', 'a', 'b'], [file_get_contents($this->files->privatePath('app.key')), file_get_contents($this->root.'/storage/logs/old/a.log'), file_get_contents($this->root.'/storage/logs/b.log')]);
        self::assertSame(0600, fileperms($this->files->privatePath('app.key')) & 0777);
        self::assertSame([], glob($this->root.'/var/*'));
    }

    public function test_links_are_never_followed_while_moving(): void
    {
        mkdir($this->root.'/var');
        symlink('/etc/hostname', $this->root.'/var/link');
        $this->assertProblem('move', fn () => MovedFiles::move([$this->root.'/var' => $this->root.'/storage/x']));
    }

    public function test_a_first_installation_that_stops_keeps_its_settings_and_can_be_finished(): void
    {
        foreach (['vendor/composer', 'database'] as $folder) {
            mkdir($this->root.'/'.$folder, 0750, true);
        }
        foreach (['vendor/autoload.php', 'vendor/composer/autoload_real.php', 'vendor/composer/autoload_static.php', 'vendor/composer/installed.php'] as $file) {
            file_put_contents($this->root.'/'.$file, '<?php');
        }
        file_put_contents($this->root.'/bootstrap/app.php', "<?php throw new RuntimeException('stopped');");
        $installer = new Installer(new FixtureInstall($this->files), new SetupTexts('hr'));
        $input = ['app_name' => 'Tim "A" $1 č', 'url' => 'https://App.example.test/', 'driver' => '', 'admin_email' => 'ana@example.test', 'admin_password' => 'dobra lozinka', 'admin_confirmation' => 'dobra lozinka'];
        $visitor = ['url' => 'https://app.example.test', 'local' => true, 'address' => '192.0.2.1'];
        $this->assertProblem('url', static fn () => $installer->apply(['url' => 'http://app.example.test'] + $input, $visitor));
        $elsewhere = ['url' => 'https://other.example.test', 'local' => false] + $visitor;
        $this->assertProblem('setup_code', static fn () => $installer->apply($input, $elsewhere));
        $code = trim((string) file_get_contents($this->root.'/'.SetupCode::FILE));
        self::assertMatchesRegularExpression('/^[A-Z2-9]{5}-[A-Z2-9]{5}-[A-Z2-9]{5}$/D', $code);
        $this->assertProblem('setup_code', static fn () => $installer->apply(['setup_code' => substr($code, 0, -1)] + $input, $elsewhere));
        $this->assertProblem('url', static fn () => $installer->apply(['setup_code' => ' '.strtolower(str_replace('-', '', $code))] + $input, $elsewhere));
        $this->assertProblem('password_common', static fn () => $installer->apply(['admin_password' => 'lozinka1', 'admin_confirmation' => 'lozinka1'] + $input, $visitor));
        $this->assertProblem('smtp', static fn () => $installer->apply(['smtp_enabled' => '1'] + $input, $visitor));
        $this->assertProblem('captcha', static fn () => $installer->apply(['captcha_enabled' => '1'] + $input, $visitor));
        self::assertFileDoesNotExist($this->root.'/.env');
        $_SERVER['DB_CONNECTION'] = 'mysql';
        try {
            $this->assertProblem('conflict', static fn () => $installer->apply($input, $visitor));
        } finally {
            unset($_SERVER['DB_CONNECTION']);
        }
        foreach ([1, 2] as $ignored) {
            try {
                $installer->apply($input, $visitor);
                self::fail('The broken app started.');
            } catch (\RuntimeException $error) {
                self::assertSame('stopped', $error->getMessage());
            }
            self::assertSame(['adopt', true, false], [$this->files->state()->mode->value, $this->files->state()->unfinished, $this->files->state()->needsBackup()]);
            $env = Dotenv::parse((string) file_get_contents($this->root.'/.env'));
            $key ??= $env['APP_KEY'];
            self::assertSame(['Tim "A" $1 č', 'https://app.example.test', 'true', $key], [$env['APP_NAME'], $env['APP_URL'], $env['SESSION_SECURE_COOKIE'], $env['APP_KEY']]);
        }
        self::assertSame(0600, fileperms($this->root.'/.env') & 0777);
        self::assertStringNotContainsString('dobra lozinka', (string) file_get_contents($this->root.'/.env'));
    }

    public function test_the_setup_code_stays_the_same_until_it_is_used(): void
    {
        $code = new SetupCode($this->files);
        $first = $code->prepare();
        self::assertSame([$first, true, false, 0600], [$code->prepare(), $code->matches($first), $code->matches(''), fileperms($this->root.'/'.SetupCode::FILE) & 0777]);
        $code->forget();
        self::assertFileDoesNotExist($this->root.'/'.SetupCode::FILE);
        self::assertNotSame($first, $code->prepare());
    }

    public function test_both_languages_have_every_text(): void
    {
        $folder = dirname(__DIR__, 2).'/src/Setup';
        [$croatian, $english] = [require $folder.'/texts/hr.php', require $folder.'/texts/en.php'];
        self::assertSame(array_keys($croatian), array_keys($english));
        foreach ($croatian as $key => $text) {
            preg_match_all('/:[a-z]+\b/', $text, $here);
            preg_match_all('/:[a-z]+\b/', $english[$key], $there);
            self::assertEqualsCanonicalizing($here[0], $there[0], $key);
        }
        foreach (glob($folder.'/*.php') ?: [] as $file) {
            preg_match_all("/new SetupProblem\\('([a-z_]+)'/", (string) file_get_contents($file), $problems);
            self::assertSame([], array_diff($problems[1], array_keys($croatian)), basename($file));
        }
        self::assertSame('Prvo nadogradite na verziju 1.2.3, a zatim na ovu.', (new SetupTexts('hr'))->get('too_old', ['detail' => '1.2.3']));
        self::assertSame((new SetupTexts('hr'))->get('done'), (new SetupTexts('../x'))->get('done'));
    }
}
