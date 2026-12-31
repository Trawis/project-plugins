<?php

declare(strict_types=1);

namespace Trawis\Base\Ui;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Trawis\Base\Http\CachedFile;

final class UiController
{
    public function __invoke(Request $request, string $name): Response
    {
        return CachedFile::response($request, Assets::content($name), Assets::TYPES[$name]);
    }
}
