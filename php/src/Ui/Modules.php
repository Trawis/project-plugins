<?php

declare(strict_types=1);

namespace Trawis\Base\Ui;

use Trawis\Base\Http\CachedFile;

/**
 * The app's JavaScript modules in public/js. The folder in their address changes with their content, so browsers keep them:
 * /js/<version>/app.js imports './calendar.js' and, from the base, './base/ui.js', all from the same version.
 */
final class Modules
{
    /** Modules of the base that an app's modules import from './base/'. */
    private const BASE = ['locale.js', 'ui.js'];

    public static function url(string $name): string
    {
        return '/js/'.self::version().'/'.$name;
    }

    /** @return list<string> addresses for <link rel="modulepreload">, so that the browser loads all modules at once */
    public static function all(): array
    {
        return array_map(self::url(...), array_keys(self::files()));
    }

    public static function version(): string
    {
        return CachedFile::version(implode("\0", array_map(static fn (string $file): string => (string) file_get_contents($file), self::files())));
    }

    /** @return array<string, string> name => file */
    public static function files(): array
    {
        $files = [];
        foreach (glob(public_path('js/*.js')) ?: [] as $file) {
            $files[basename($file)] = $file;
        }
        foreach (self::BASE as $name) {
            $files['base/'.$name] = dirname(__DIR__, 2).'/resources/js/'.$name;
        }

        return $files;
    }
}
