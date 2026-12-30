<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Moves private files to another folder of the same app. Everything is copied and compared before the first original is removed,
 * and an interrupted move can simply run again.
 */
final class MovedFiles
{
    /** @param  array<string, string>  $files  full path of a file or folder => its new full path; missing ones are skipped */
    public static function move(array $files): void
    {
        $copies = [];
        foreach ($files as $from => $to) {
            foreach (self::files($from) as $file) {
                $copies[$file] = $to.substr($file, strlen($from));
            }
        }
        foreach ($copies as $from => $to) {
            self::copy($from, $to);
        }
        foreach ($copies as $from => $to) {
            if (! self::same($from, $to)) {
                throw new SetupProblem('move', basename($from));
            }
        }
        foreach (array_keys($copies) as $from) {
            if (! @unlink($from) && is_file($from)) {
                throw new SetupProblem('move', basename($from));
            }
        }
        foreach (array_keys($files) as $from) {
            self::removeEmpty($from);
        }
    }

    private static function copy(string $from, string $to): void
    {
        if (is_file($to)) {
            // Left by an interrupted move, or a file that must not be lost.
            if (! self::same($from, $to)) {
                throw new SetupProblem('move', basename($from));
            }

            return;
        }
        if (! is_dir(dirname($to)) && ! @mkdir(dirname($to), 0750, true) && ! is_dir(dirname($to))) {
            throw new SetupProblem('folder', basename(dirname($to)));
        }
        $temporary = $to.'.moving';
        if (! @copy($from, $temporary) || ! self::same($from, $temporary) || (! @chmod($temporary, (int) fileperms($from) & 0777) && DIRECTORY_SEPARATOR !== '\\')
            || ! @touch($temporary, (int) filemtime($from)) || ! @rename($temporary, $to)) {
            @unlink($temporary);
            throw new SetupProblem('move', basename($from));
        }
    }

    private static function same(string $first, string $second): bool
    {
        clearstatcache(true, $second);

        return is_file($second) && filesize($first) === filesize($second) && hash_equals((string) hash_file('sha256', $first), (string) hash_file('sha256', $second));
    }

    /** @return list<string> */
    private static function files(string $path): array
    {
        if (is_link($path)) {
            throw new SetupProblem('move', basename($path));
        }
        if (! is_dir($path)) {
            return is_file($path) ? [$path] : [];
        }
        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file) {
            /** @var SplFileInfo $file */
            if ($file->isLink()) {
                throw new SetupProblem('move', $file->getBasename());
            }
            $files[] = $file->getPathname();
        }

        return $files;
    }

    private static function removeEmpty(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $folder) {
            /** @var SplFileInfo $folder */
            if ($folder->isDir()) {
                @rmdir($folder->getPathname());
            }
        }
        @rmdir($path);
    }
}
