<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

/**
 * The files of one installed app: which version they are, which version was installed last, and whether anybody uses them now.
 * Needs neither Composer nor Laravel, because it also has to work in the middle of an upload.
 */
final class Installation
{
    /** Folders that the app writes to. */
    public const FOLDERS = ['storage/app/private', 'storage/logs', 'storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache/data', 'bootstrap/cache'];

    private const VERSION = '/^\d+\.\d+\.\d+(?:-rc\.[1-9][0-9]*)?$/D';

    public function __construct(public readonly string $root) {}

    public function path(string $file): string
    {
        return $this->root.'/'.$file;
    }

    public function privatePath(string $file): string
    {
        return $this->path('storage/app/private/'.$file);
    }

    public function prepare(): void
    {
        foreach (self::FOLDERS as $folder) {
            $path = $this->path($folder);
            if (! is_dir($path) && ! @mkdir($path, 0750, true) && ! is_dir($path)) {
                throw new SetupProblem('folder', $folder);
            }
            if (! is_writable($path)) {
                throw new SetupProblem('folder', $folder);
            }
        }
    }

    /** @return array{version: string, build: string} the uploaded package */
    public function package(): array
    {
        $version = trim((string) @file_get_contents($this->path('VERSION')));
        $build = is_file($this->path('BUILD_ID')) ? trim((string) file_get_contents($this->path('BUILD_ID'))) : 'source';
        if (! preg_match(self::VERSION, $version) || ($build !== 'source' && ! preg_match('/^[a-f0-9]{40}$/D', $build))) {
            throw new SetupProblem('package');
        }

        return ['version' => $version, 'build' => $build];
    }

    /** @return array{version: string, build: string}|null what was installed last; null before the first installation */
    public function installed(): ?array
    {
        $path = $this->privatePath('installation.json');
        if (! is_file($path)) {
            return null;
        }
        $record = json_decode((string) file_get_contents($path), true);
        if (! is_array($record) || ! is_string($record['version'] ?? null) || ! preg_match(self::VERSION, $record['version']) || ! is_string($record['build'] ?? null)) {
            throw new SetupProblem('marker');
        }

        return ['version' => $record['version'], 'build' => $record['build']];
    }

    public function state(): SetupState
    {
        $package = $this->package();
        $installed = $this->installed();
        $configured = is_file($this->path('.env'));
        $pending = is_file($this->privatePath('deployment.pending')) ? trim((string) file_get_contents($this->privatePath('deployment.pending'))) : null;
        $mode = match (true) {
            $installed !== null && ! $configured => SetupMode::Recovery,
            $installed !== null && version_compare($package['version'], $installed['version'], '<') => SetupMode::Downgrade,
            ! $configured => SetupMode::Install,
            $installed === null => SetupMode::Adopt,
            $package !== $installed => SetupMode::Update,
            $pending !== null => SetupMode::Repair,
            default => SetupMode::Ready,
        };

        return new SetupState($mode, $package, $installed, $configured, $configured && $installed === null && $pending === 'initial-install');
    }

    /**
     * Requests and scheduled tasks share the lock; setup takes it alone. It is held until the returned handle is released.
     *
     * @return resource
     */
    public function lock(int $operation, string $file = 'storage/app/private/deployment.lock'): mixed
    {
        $this->prepare();
        $handle = fopen($this->path($file), 'c+');
        if ($handle === false) {
            throw new SetupProblem('folder', dirname($file));
        }
        if (! flock($handle, $operation | LOCK_NB)) {
            fclose($handle);
            throw new SetupProblem('busy');
        }

        return $handle;
    }

    /** @param  resource  $handle */
    public function unlock(mixed $handle): void
    {
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    /** Readable only by the hosting account; the file is complete or not there at all. */
    public function write(string $path, string $contents): void
    {
        $temporary = tempnam(dirname($path), '.setup-');
        if ($temporary === false) {
            throw new SetupProblem('folder', basename(dirname($path)));
        }
        try {
            if ((! chmod($temporary, 0600) && DIRECTORY_SEPARATOR !== '\\') || file_put_contents($temporary, $contents) !== strlen($contents) || ! rename($temporary, $path)) {
                throw new SetupProblem('folder', basename(dirname($path)));
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    /** An upload replaces files while OPcache may still serve the old ones for a while, which would mix two versions in one upgrade. */
    public function forgetCompiledFiles(): void
    {
        clearstatcache(true);
        if (! function_exists('opcache_get_status') || ! function_exists('opcache_invalidate')) {
            return;
        }
        $prefix = (realpath($this->root) ?: $this->root).DIRECTORY_SEPARATOR;
        $status = @opcache_get_status(true);
        foreach (array_keys(is_array($status) ? $status['scripts'] ?? [] : []) as $file) {
            if (str_starts_with((string) $file, $prefix)) {
                @opcache_invalidate((string) $file, true);
            }
        }
    }

    public function complete(): bool
    {
        foreach (['vendor/autoload.php', 'vendor/composer/autoload_real.php', 'vendor/composer/autoload_static.php', 'vendor/composer/installed.php', 'bootstrap/app.php'] as $file) {
            if (! is_file($this->path($file))) {
                return false;
            }
        }

        return true;
    }
}
