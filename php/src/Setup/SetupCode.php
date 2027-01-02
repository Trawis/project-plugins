<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

/**
 * Proves that the person who makes the first installation can read the app's private files. Without it, whoever opens the
 * page first could take over an uploaded app before its owner does.
 */
final class SetupCode
{
    public const FILE = 'storage/app/private/setup-code.txt';

    /** Without letters and digits that look alike. */
    private const SIGNS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly Installation $files) {}

    /** Writes the file when it isn't there. */
    public function prepare(): string
    {
        $this->files->prepare();
        $path = $this->files->path(self::FILE);
        $code = is_file($path) ? trim((string) file_get_contents($path)) : '';
        if ($code === '') {
            for ($i = 0; $i < 15; $i++) {
                $code .= ($i > 0 && $i % 5 === 0 ? '-' : '').self::SIGNS[random_int(0, strlen(self::SIGNS) - 1)];
            }
            $this->files->write($path, $code."\n");
        }

        return $code;
    }

    public function matches(#[\SensitiveParameter] string $entered): bool
    {
        return hash_equals(self::plain($this->prepare()), self::plain($entered));
    }

    public function forget(): void
    {
        $path = $this->files->path(self::FILE);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private static function plain(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }
}
