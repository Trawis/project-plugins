<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Trawis\Base\Accounts\Accounts;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Backup\Backup;
use Trawis\Base\Cron\Housekeeping;
use Trawis\Base\Tests\Fixtures\Person;
use Trawis\Base\Tests\TestCase;
use ZipArchive;

#[RequiresPhpExtension('zip')]
final class BackupTest extends TestCase
{
    use DatabaseMigrations;

    private const PASSWORD = 'dobra lozinka';

    protected array $base = ['plugins' => ['accounts', 'audit', 'backup', 'cron', 'status'], 'accounts' => ['model' => Person::class, 'active' => 'is_active'], 'status' => ['layout' => 'plain', 'middleware' => ['web', 'base.signed-in']]];

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['view']->getFinder()->addLocation(dirname(__DIR__).'/Fixtures/views');
        $this->app->setLocale('hr');
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32)), 'app.name' => 'Naše Bilješke']);
        $this->root = sys_get_temp_dir().'/base-backup-'.bin2hex(random_bytes(6));
        foreach (['storage/app/private/notes', 'storage/app/private/backup', 'storage/framework/views', 'storage/logs'] as $folder) {
            mkdir($this->root.'/'.$folder, 0700, true);
        }
        foreach (['.env' => 'SECRET=1', 'VERSION' => "2.0.0\n", 'storage/app/private/installation.json' => '{}', 'storage/app/private/notes/a č.txt' => 'note', 'storage/app/private/setup-attempts.json' => '{}',
            'storage/app/private/deployment.lock' => '', 'storage/app/private/.setup-x' => '', 'storage/logs/laravel.log' => 'log', 'storage/app/private/backup/old.zip' => 'old'] as $file => $content) {
            file_put_contents($this->root.'/'.$file, $content);
        }
        touch($this->root.'/storage/app/private/backup/old.zip', time() - 7200);
        symlink('/etc/hostname', $this->root.'/storage/app/private/link');
        $this->app->setBasePath($this->root);
        DB::statement('CREATE TABLE people (id varchar(36), email varchar(100), password_hash varchar(255), is_active int)');
        DB::table('people')->insert(['id' => 'a', 'email' => 'ana@example.test', 'password_hash' => password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]), 'is_active' => 1]);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->root);
        parent::tearDown();
    }

    private function signIn(): void
    {
        $this->app->make(Accounts::class)->signIn(Person::query()->firstOrFail());
    }

    /** @return list<string> */
    private function leftovers(): array
    {
        return array_map(basename(...), glob($this->root.'/storage/app/private/backup/*') ?: []);
    }

    public function test_the_file_holds_the_database_and_the_private_files(): void
    {
        $this->signIn();
        $this->get('/admin/status')->assertOk()->assertSee('Kopija još nije preuzeta.')->assertSee('action="/admin/status/backup"', false);
        $response = $this->post('/admin/status/backup', ['password' => self::PASSWORD])->assertOk()->assertHeader('Content-Type', 'application/zip')->assertDownload();
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertMatchesRegularExpression('/filename=nase-biljeske-backup-\d{4}-\d\d-\d\d-\d{6}\.zip/', (string) $response->headers->get('Content-Disposition'));
        $download = $response->baseResponse;
        self::assertInstanceOf(BinaryFileResponse::class, $download);
        $path = $download->getFile()->getPathname();
        self::assertSame(0600, fileperms($path) & 0777);
        $zip = new ZipArchive;
        self::assertTrue($zip->open($path, ZipArchive::CHECKCONS));
        $names = array_map(static fn (int $i): string => (string) $zip->getNameIndex($i), range(0, $zip->numFiles - 1));
        sort($names);
        self::assertSame(['README.txt', 'database.sqlite', 'files/.env', 'files/VERSION', 'files/storage/app/private/installation.json', 'files/storage/app/private/notes/a č.txt'], $names);
        self::assertSame('SECRET=1', $zip->getFromName('files/.env'));
        self::assertStringContainsString('Verzija: 2.0.0', (string) $zip->getFromName('README.txt'));
        file_put_contents($this->root.'/copy.sqlite', (string) $zip->getFromName('database.sqlite'));
        self::assertSame('ana@example.test', (new PDO('sqlite:'.$this->root.'/copy.sqlite'))->query('SELECT email FROM people')->fetchColumn());
        self::assertSame([basename($path)], $this->leftovers());
        ob_start();
        $download->sendContent();
        ob_end_clean();
        self::assertSame([], $this->leftovers());
        self::assertSame(['backup.download', 'a'], [(new Audit)->latest()[0]['action'], (new Audit)->latest()[0]['actor_id']]);
        $this->get('/admin/status')->assertSee('Zadnja preuzeta kopija:')->assertSee('Preuzeta sigurnosna kopija');
    }

    public function test_nobody_gets_it_without_signing_in_and_the_password(): void
    {
        $this->post('/admin/status/backup', ['password' => self::PASSWORD])->assertRedirect('/');
        $this->signIn();
        foreach ([['password' => 'kriva'], ['password' => ['a']], []] as $input) {
            $this->post('/admin/status/backup', $input)->assertRedirect('/admin/status')->assertSessionHas('problem', 'Trenutačna lozinka nije ispravna.');
        }
        $this->get('/admin/status/backup')->assertMethodNotAllowed();
        foreach ([1, 2] as $ignored) {
            $this->post('/admin/status/backup', ['password' => 'kriva']);
        }
        $this->post('/admin/status/backup', ['password' => self::PASSWORD])->assertTooManyRequests();
        self::assertSame(['old.zip'], $this->leftovers());
    }

    public function test_a_failed_backup_leaves_nothing_behind(): void
    {
        $this->signIn();
        config(['base.backup.files' => ['storage/app/private']]);
        chmod($this->root.'/storage/app/private/backup', 0700);
        DB::connection()->beforeExecuting(static function (string $query): void {
            str_starts_with($query, 'VACUUM') && throw new \RuntimeException('disk full');
        });
        $this->post('/admin/status/backup', ['password' => self::PASSWORD])->assertRedirect('/admin/status')->assertSessionHas('problem');
        self::assertSame([], $this->leftovers());
    }

    public function test_cleaning_removes_interrupted_downloads(): void
    {
        file_put_contents($this->root.'/storage/app/private/backup/new.zip', 'running');
        $this->app->make(Housekeeping::class)->run();
        self::assertSame(['new.zip'], $this->leftovers());
        self::assertTrue(Backup::possible());
    }
}
