<?php

declare(strict_types=1);

namespace Trawis\Base\Locale;

use Illuminate\Support\Facades\Lang;
use Trawis\Base\Http\CachedFile;

/** The text groups that the page's JavaScript may read. */
final class BrowserTexts
{
    /** For <html data-texts="…">. The address changes with the texts, so the browser loads them once. */
    public static function url(?string $language = null): string
    {
        $language ??= app()->getLocale();

        return route('base.locale.texts', ['language' => $language, 'v' => CachedFile::version(self::json($language))], false);
    }

    public static function json(string $language): string
    {
        $texts = [];
        foreach ((array) config('base.locale.browser') as $group) {
            $lines = Lang::get($group, [], $language);
            $texts[$group] = is_array($lines) ? $lines : [];
        }

        return json_encode($texts, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT);
    }
}
