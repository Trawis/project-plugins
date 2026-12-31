<?php

declare(strict_types=1);

namespace Trawis\Base\Ui;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Trawis\Base\Http\CachedFile;

final class UiController
{
    public function file(Request $request, string $name): Response
    {
        return CachedFile::response($request, Assets::content($name), Assets::TYPES[$name]);
    }

    /** The web server can send the app's own modules without PHP, see "Page" in the documentation. */
    public function module(Request $request, string $version, string $name): Response
    {
        $file = Modules::files()[$name] ?? abort(404);

        return CachedFile::response($request, (string) file_get_contents($file), 'text/javascript; charset=utf-8', $version === Modules::version());
    }
}
