<?php

declare(strict_types=1);

namespace Trawis\Base\Backup;

use FilesystemIterator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Trawis\Base\Locale\Dates;
use ZipArchive;

/** One ZIP with the database, the settings and the private files: everything that a new upload of the app doesn't bring back. */
class Backup
{
    public const ACTION = 'backup.download';

    /** Where the file is put together. Never part of a backup itself. */
    private const FOLDER = 'storage/app/private/backup';

    /** Files that say what is going on right now, which must not come back with a restored backup. */
    private const PASSING = '~^storage/app/private/(?:backup/|setup-attempts\.json$|setup-code\.txt$|deployment\.(?:lock|pending)$|\.)~';

    public static function possible(): bool
    {
        return class_exists(ZipArchive::class);
    }

    public static function name(): string
    {
        return (Str::slug((string) config('app.name')) ?: 'app').'-backup-'.now((string) config('base.locale.timezone'))->format('Y-m-d-His').'.zip';
    }

    /** When somebody downloaded the last one; null when the log doesn't know. */
    public static function last(): ?Carbon
    {
        $time = in_array('audit', (array) config('base.plugins'), true) ? DB::table('base_audit')->where('action', self::ACTION)->max('happened_at') : null;

        return is_string($time) ? Carbon::parse($time, 'UTC') : null;
    }

    /** @return string the full path of the ZIP; whoever sends it deletes it afterwards */
    public function create(): string
    {
        // A large database takes longer than a page may.
        function_exists('set_time_limit') && @set_time_limit(0);
        self::prune();
        $folder = base_path(self::FOLDER);
        if (! is_dir($folder) && ! @mkdir($folder, 0700, true) && ! is_dir($folder)) {
            throw new RuntimeException('The folder for backups can not be created.');
        }
        $base = $folder.'/'.bin2hex(random_bytes(16));
        $zip = new ZipArchive;
        $done = false;
        try {
            if ($zip->open($base.'.zip', ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException('The backup file can not be created.');
            }
            chmod($folder, 0700);
            $database = $this->database($base);
            $added = $zip->addFile($base.'.db', $database) && $zip->addFromString('README.txt', $this->instructions($database));
            foreach ($this->files() as $name => $path) {
                $added = $added && $zip->addFile($path, 'files/'.$name);
            }
            // The files are read only now.
            if (! $added || ! $zip->close()) {
                throw new RuntimeException('The backup file can not be written.');
            }
            chmod($base.'.zip', 0600);
            $done = true;

            return $base.'.zip';
        } finally {
            @unlink($base.'.db');
            if (! $done) {
                @unlink($base.'.zip');
            }
        }
    }

    /** Deletes what an interrupted download left behind. */
    public static function prune(): void
    {
        foreach (glob(base_path(self::FOLDER).'/*') ?: [] as $file) {
            if (is_file($file) && (int) @filemtime($file) < time() - 3600) {
                @unlink($file);
            }
        }
    }

    /** @return string the name of the database file inside the ZIP */
    private function database(string $base): string
    {
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite') {
            $connection->statement('VACUUM INTO ?', [$base.'.db']);

            return 'database.sqlite';
        }
        $file = fopen($base.'.db', 'xb') ?: throw new RuntimeException('The backup file can not be created.');
        chmod($base.'.db', 0600);
        // Its own connection, because it reads row by row and sees the database as it was at one moment.
        DB::connectUsing('base-backup', (array) $connection->getConfig(), true);
        $pdo = DB::connection('base-backup')->getPdo();
        try {
            (new DatabaseDump($pdo))->write($file);
        } finally {
            fclose($file);
            DB::purge('base-backup');
        }

        return 'database.sql';
    }

    /** @return array<string, string> name inside the ZIP => full path */
    private function files(): array
    {
        $files = [];
        foreach ((array) config('base.backup.files') as $name) {
            $path = base_path((string) $name);
            if (is_link($path)) {
                continue;
            }
            $found = is_dir($path) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) : (is_file($path) ? [new SplFileInfo($path)] : []);
            foreach ($found as $file) {
                /** @var SplFileInfo $file */
                $inside = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen(base_path()) + 1));
                if ($file->isFile() && ! $file->isLink() && ! preg_match(self::PASSING, $inside)) {
                    $files[$inside] = $file->getPathname();
                }
            }
        }

        return $files;
    }

    private function instructions(string $database): string
    {
        $version = base_path('VERSION');

        return __('base::backup.readme', [
            'app' => (string) config('app.name'), 'version' => is_file($version) ? trim((string) file_get_contents($version)) : '–', 'time' => Dates::dateTime(now('UTC')), 'file' => $database,
        ])."\n";
    }
}
