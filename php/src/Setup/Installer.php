<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

use Dotenv\Dotenv;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Encryption\Encrypter;
use InvalidArgumentException;
use PDO;
use Throwable;
use Trawis\Base\Pwa\VapidKeys;
use Trawis\Base\Settings\AppUrl;
use Trawis\Base\Settings\OptionalFeatures;

/** Installs, finishes and upgrades an app. Nothing is changed before the person is allowed to and the backup is confirmed. */
final class Installer
{
    /** What the installer was doing when it stopped; for the log. */
    public string $stage = 'prepare';

    /** @var list<array{label: string, ok: bool}> */
    public array $checks = [];

    private readonly Installation $files;

    public function __construct(private readonly AppInstall $app, private readonly SetupTexts $texts)
    {
        $this->files = $app->installation;
    }

    /** @return list<string> what the server lacks, in words */
    public function missing(): array
    {
        $missing = [];
        if (version_compare(PHP_VERSION, '8.3.0', '<')) {
            $missing[] = $this->texts->get('php', ['version' => PHP_VERSION]);
        }
        $drivers = array_map(static fn (string $driver): string => 'pdo_'.$driver, $this->app->databases());
        foreach ($this->app->extensions() as $extension) {
            if (! extension_loaded($extension)) {
                $missing[] = $this->texts->get('extension', ['name' => $extension]);
            }
        }
        if (array_filter($drivers, extension_loaded(...)) === []) {
            $missing[] = $this->texts->get('extension', ['name' => implode(' / ', $drivers)]);
        }
        if (! $this->files->complete()) {
            $missing[] = $this->texts->get('incomplete');
        }

        return $missing;
    }

    /**
     * @param  array<string, string>  $input  the submitted form
     * @param  array{url: string, local: bool, address: string}  $visitor
     */
    public function apply(#[\SensitiveParameter] array $input, array $visitor): SetupState
    {
        $locks = [$this->files->lock(LOCK_EX)];
        try {
            foreach ($this->app->earlierLocks() as $file) {
                if (is_file($this->files->path($file))) {
                    $locks[] = $this->files->lock(LOCK_EX, $file);
                }
            }

            return $this->applyAlone($input, $visitor);
        } finally {
            array_map($this->files->unlock(...), $locks);
        }
    }

    /**
     * @param  array<string, string>  $input
     * @param  array{url: string, local: bool, address: string}  $visitor
     */
    private function applyAlone(#[\SensitiveParameter] array $input, array $visitor): SetupState
    {
        $state = $this->files->state();
        if ($state->mode === SetupMode::Ready) {
            return $state;
        }
        if ($state->mode->blocked()) {
            throw new SetupProblem($state->mode->value);
        }
        if ($this->missing() !== []) {
            throw new SetupProblem('requirements');
        }
        if ($state->needsBackup() && ($input['backup'] ?? '') !== 'yes') {
            throw new SetupProblem('backup');
        }
        require_once $this->files->path('vendor/autoload.php');

        $administrator = null;
        if ($state->configured) {
            $this->stage = 'existing_database';
            $env = array_map(strval(...), Dotenv::parse((string) file_get_contents($this->files->path('.env'))));
            $database = SetupDatabase::connect($env, $this->files->path('database/database.sqlite'));
            $administrator = $this->authorize($database, $state, $input, $visitor);
            $this->requireUpgradePath($state->installed['version'] ?? $this->app->earlierVersion($database), $state->package['version']);
            unset($database);
        } else {
            $this->requireCode($input, $visitor);
            $administrator = Administrators::details($input);
            $this->configure($input, $visitor, $administrator['email']);
        }

        $this->stage = 'files';
        $this->files->write($this->files->privatePath('deployment.pending'), ($state->configured && ! $state->unfinished ? 'applying' : 'initial-install')."\n");
        $this->app->beforeStart();
        foreach (['bootstrap/cache/*.php', 'storage/framework/views/*.php'] as $generated) {
            // Written by the earlier version.
            foreach (glob($this->files->path($generated)) ?: [] as $file) {
                if (! unlink($file)) {
                    throw new SetupProblem('folder', dirname($generated));
                }
            }
        }

        $this->stage = 'start';
        /** @var Application $laravel */
        $laravel = require $this->files->path('bootstrap/app.php');
        $kernel = $laravel->make(Kernel::class);
        $kernel->bootstrap();
        $this->requireKey((string) $laravel->make('config')->get('app.key'));

        $this->stage = 'migrate';
        SetupDatabase::requireInnoDb($laravel->make('db')->connection()->getPdo());
        if ($kernel->call('migrate', ['--force' => true]) !== 0) {
            throw new SetupProblem('migrate');
        }
        $this->stage = 'administrator';
        if ($administrator !== null) {
            $this->app->createAdministrator($administrator['email'], $administrator['password'], $administrator['name']);
        }
        $this->stage = 'after_migrations';
        $this->app->afterMigrations();
        $this->stage = 'verification';
        $this->verify($laravel);
        $this->stage = 'files';
        foreach ($this->app->retiredFiles() as $file) {
            $path = $this->files->path($file);
            if ((is_file($path) || is_link($path)) && ! unlink($path)) {
                throw new SetupProblem('folder', dirname($file));
            }
        }

        $this->files->write($this->files->privatePath('installation.json'), json_encode($state->package + ['applied_at' => gmdate(DATE_ATOM)], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n");
        if (! unlink($this->files->privatePath('deployment.pending'))) {
            throw new SetupProblem('folder', 'storage/app/private');
        }
        (new SetupCode($this->files))->forget();

        return $this->files->state();
    }

    /**
     * @param  array<string, string>  $input
     * @param  array{url: string, local: bool, address: string}  $visitor
     * @return array{email: string, password: string, name: string}|null the first administrator, if there is none yet
     */
    private function authorize(PDO $database, SetupState $state, #[\SensitiveParameter] array $input, array $visitor): ?array
    {
        $administrators = new Administrators($this->app);
        if ($administrators->missing($database)) {
            if ($state->installed !== null) {
                throw new SetupProblem('administrators');
            }
            $this->requireCode($input, $visitor);

            return Administrators::details($input);
        }
        $administrators->signIn($database, $input['admin_email'] ?? '', $input['admin_password'] ?? '', $visitor['address']);

        return null;
    }

    /**
     * @param  array<string, string>  $input
     * @param  array{url: string, local: bool, address: string}  $visitor
     */
    private function requireCode(#[\SensitiveParameter] array $input, array $visitor): void
    {
        if (! $visitor['local'] && ! (new SetupCode($this->files))->matches($input['setup_code'] ?? '')) {
            throw new SetupProblem('setup_code');
        }
    }

    private function requireUpgradePath(?string $from, string $to): void
    {
        $from = $from === null ? '' : ltrim($from, 'v');
        if (! preg_match('/^\d+\.\d+\.\d+/', $from)) {
            return;
        }
        if (version_compare($to, $from, '<')) {
            throw new SetupProblem('downgrade');
        }
        $oldest = $this->app->oldestVersion();
        if ($oldest !== null && version_compare($from, $oldest, '<')) {
            throw new SetupProblem('too_old', $oldest);
        }
    }

    /**
     * Writes .env for a new installation. An existing one is never changed.
     *
     * @param  array<string, string>  $input
     * @param  array{url: string, local: bool, address: string}  $visitor
     */
    private function configure(#[\SensitiveParameter] array $input, array $visitor, string $email): void
    {
        $this->stage = 'configuration';
        $url = AppUrl::canonical($input['url'] ?? '');
        $local = str_starts_with($url, 'http://') && in_array(parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]'], true);
        // The address in the browser proves that this address leads here; only a developer's own computer may differ.
        if ($url === '' || (! $visitor['local'] && $url !== $visitor['url']) || (! str_starts_with($url, 'https://') && ! ($local && $visitor['local']))) {
            throw new SetupProblem('url');
        }
        $name = trim($input['app_name'] ?? '');
        if ($name === '' || ! mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 100 || preg_match('/[\p{Cc}\p{Cf}]/u', $name)) {
            throw new SetupProblem('app_name');
        }
        // The form asks only a developer, who can choose.
        $driver = ($input['driver'] ?? '') ?: $this->app->databases()[0];
        if (! in_array($driver, $this->app->databases(), true) || ($driver === 'sqlite' && ! $visitor['local'])) {
            throw new SetupProblem('database_settings');
        }
        $env = ['APP_NAME' => $name, 'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'APP_URL' => $url, 'SESSION_SECURE_COOKIE' => $local ? 'false' : 'true', 'DB_CONNECTION' => $driver] + $this->app->environment();
        $env += $driver === 'mysql' ? $this->mysql($input) : [];
        try {
            $env += OptionalFeatures::environment($input, $this->app->features());
        } catch (InvalidArgumentException $error) {
            throw new SetupProblem(str_contains($error->getMessage(), 'CAPTCHA') ? 'captcha' : 'smtp', previous: $error);
        }
        if (($env['PUSH_ENABLED'] ?? '') === 'true') {
            $env += VapidKeys::environment($email);
        }

        $this->stage = 'initial_database';
        $sqlite = $this->files->path('database/database.sqlite');
        if ($driver === 'sqlite' && ! is_file($sqlite)) {
            $this->files->write($sqlite, '');
        }
        [$env, $database] = SetupDatabase::first($env, static fn (array $candidate): PDO => SetupDatabase::connect($candidate, $sqlite));
        SetupDatabase::requireInnoDb($database);
        if (Administrators::tables($database) !== []) {
            throw new SetupProblem('not_empty');
        }

        $this->stage = 'configuration';
        $content = '';
        foreach ($env as $key => $value) {
            $content .= $key.'="'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value)."\"\n";
            // The server's own variables win over .env, so a different one would make the app use other settings than it shows.
            $given = $_SERVER[$key] ?? getenv($key);
            if (is_string($given) && $given !== $value) {
                throw new SetupProblem('conflict', $key);
            }
        }
        if (Dotenv::parse($content) !== $env) {
            throw new SetupProblem('characters');
        }
        $this->files->write($this->files->path('.env'), $content);
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    private function mysql(#[\SensitiveParameter] array $input): array
    {
        $env = [];
        foreach (['host' => 'DB_HOST', 'port' => 'DB_PORT', 'database' => 'DB_DATABASE', 'username' => 'DB_USERNAME', 'password' => 'DB_PASSWORD'] as $field => $key) {
            $value = $input[$field] ?? '';
            if (strlen($value) > 512 || preg_match('/[\x00-\x1f\x7f]/', $value) || ($field !== 'password' && trim($value) === '')) {
                throw new SetupProblem('database_settings');
            }
            $env[$key] = $value;
        }
        if (! ctype_digit($env['DB_PORT']) || (int) $env['DB_PORT'] < 1 || (int) $env['DB_PORT'] > 65535 || ! in_array($env['DB_HOST'], ['localhost', '127.0.0.1', '::1'], true)) {
            throw new SetupProblem('database_settings');
        }

        return $env;
    }

    private function requireKey(string $key): void
    {
        $bytes = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
        if (! is_string($bytes) || ! Encrypter::supported($bytes, 'AES-256-CBC')) {
            throw new SetupProblem('key');
        }
    }

    /** Looks at the finished installation without calling other servers and without values in the report. */
    private function verify(Application $laravel): void
    {
        $config = $laravel->make('config');
        $checks = [
            'settings' => static fn (): bool => self::settingsWork($config),
            'encryption' => static fn (): bool => $laravel->make('encrypter')->decryptString($laravel->make('encrypter')->encryptString('probe')) === 'probe',
            'migrations' => fn (): bool => $this->migrated($laravel),
            'tables' => fn (): bool => array_filter($this->app->tables(), static fn (string $table): bool => ! $laravel->make('db')->connection()->getSchemaBuilder()->hasTable($table)) === [],
            'administrator' => function () use ($laravel): bool {
                $accounts = $this->app->administrators();

                return $laravel->make('db')->table('admin_bootstrap')->where('id', 1)->value('completed_at') !== null
                    && $laravel->make('db')->table($accounts['table'])->whereRaw($accounts['where'])->exists();
            },
            'storage' => fn (): bool => $this->writable(),
            'cache' => static function () use ($laravel): bool {
                $key = 'setup-check-'.bin2hex(random_bytes(8));
                $works = $laravel->make('cache')->put($key, 'ok', 60) && $laravel->make('cache')->get($key) === 'ok';
                $laravel->make('cache')->forget($key);

                return $works;
            },
            'pages' => fn (): bool => $this->pagesWork($laravel),
            'files' => fn (): bool => array_filter($this->app->files(), fn (string $file): bool => ! is_readable($this->files->path($file)) || filesize($this->files->path($file)) === 0) === [],
        ];
        $this->checks = [];
        foreach ([...$checks, ...$this->app->checks()] as $label => $check) {
            try {
                $ok = (bool) $check();
            } catch (Throwable $error) {
                $ok = false;
                error_log('Setup check failed: '.$label.' ('.$error::class.')');
            }
            $this->checks[] = ['label' => isset($checks[$label]) ? $this->texts->get('check_'.$label) : $label, 'ok' => $ok];
        }
        if (in_array(false, array_column($this->checks, 'ok'), true)) {
            throw new SetupProblem('checks');
        }
    }

    private static function settingsWork(Repository $config): bool
    {
        $url = AppUrl::canonical((string) $config->get('app.url'));
        $local = in_array(parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]'], true);
        $push = (array) $config->get('base.pwa.push');
        $smtp = (array) $config->get('mail.mailers.smtp');

        return ! $config->get('app.debug')
            && ($config->get('session.secure') ? str_starts_with($url, 'https://') : ($local || $config->get('app.env') === 'testing'))
            && $config->get('session.http_only') && $config->get('session.encrypt')
            && (empty($push['enabled']) || ($config->get('base.pwa.enabled') && VapidKeys::valid($push['vapid']['publicKey'] ?? null, $push['vapid']['privateKey'] ?? null, $push['vapid']['subject'] ?? null)))
            && ($config->get('mail.default') !== 'smtp' || (($smtp['host'] ?? '') && ($smtp['username'] ?? '') && ($smtp['password'] ?? '') && filter_var($config->get('mail.from.address'), FILTER_VALIDATE_EMAIL)))
            && (! $config->get('base.captcha.enabled') || ($config->get('base.captcha.site_key') && $config->get('base.captcha.secret_key')));
    }

    private function migrated(Application $laravel): bool
    {
        $folders = [$this->files->path('database/migrations'), ...$laravel->make('migrator')->paths()];
        $expected = [];
        foreach ($folders as $folder) {
            foreach (glob($folder.'/*.php') ?: [] as $file) {
                $expected[] = basename($file, '.php');
            }
        }

        return $expected !== [] && array_diff($expected, $laravel->make('db')->table('migrations')->pluck('migration')->all()) === [];
    }

    private function writable(): bool
    {
        foreach (Installation::FOLDERS as $folder) {
            $file = $this->files->path($folder).'/.check-'.bin2hex(random_bytes(8));
            $works = @file_put_contents($file, 'ok', LOCK_EX) === 2 && file_get_contents($file) === 'ok';
            if ((is_file($file) && ! unlink($file)) || ! $works) {
                return false;
            }
        }

        return is_readable($this->files->path('.env'));
    }

    private function pagesWork(Application $laravel): bool
    {
        foreach ($this->app->routes() as $name) {
            if ($laravel->make('router')->getRoutes()->getByName($name) === null) {
                return false;
            }
        }
        foreach ($this->app->views() as $view) {
            $path = $laravel->make('view')->getFinder()->find($view);
            $laravel->make('blade.compiler')->compile($path);
            if (! is_readable($laravel->make('blade.compiler')->getCompiledPath($path))) {
                return false;
            }
        }

        return true;
    }
}
