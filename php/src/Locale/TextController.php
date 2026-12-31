<?php

declare(strict_types=1);

namespace Trawis\Base\Locale;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Trawis\Base\Http\CachedFile;

/** Gives the page the same texts that PHP uses. Only the groups that the app lists are public. */
final class TextController
{
    public function script(Request $request): Response
    {
        return CachedFile::response($request, (string) file_get_contents(dirname(__DIR__, 2).'/resources/js/locale.js'), 'text/javascript; charset=utf-8');
    }

    public function texts(Request $request, string $language): Response
    {
        abort_unless(in_array($language, (array) config('base.locale.available'), true), 404);

        return CachedFile::response($request, BrowserTexts::json($language), 'application/json');
    }
}
