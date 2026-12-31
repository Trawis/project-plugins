<?php

declare(strict_types=1);

namespace Trawis\Base\Ui;

use Trawis\Base\Http\CachedFile;

/** Shared scripts and styles of the page. Their addresses change with their content. */
final class Assets
{
    public const TYPES = ['theme.js' => 'text/javascript; charset=utf-8', 'ui.js' => 'text/javascript; charset=utf-8', 'ui.css' => 'text/css; charset=utf-8'];

    /** Use it in <head>, before the styles, so that the page never flashes in the wrong colours. */
    public static function url(string $name): string
    {
        return route('base.ui.file', ['name' => $name, 'v' => CachedFile::version(self::content($name))], false);
    }

    public static function content(string $name): string
    {
        $file = dirname(__DIR__, 2).'/resources/'.(str_ends_with($name, '.css') ? 'css' : 'js').'/'.$name;
        $content = (string) file_get_contents($file);
        if ($name !== 'theme.js') {
            return $content;
        }
        $settings = ['key' => config('base.ui.theme_key'), 'bar' => config('base.ui.browser_bar'), 'texts' => __('base::ui.theme')];

        return 'const THEME = '.json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).";\n".$content;
    }
}
