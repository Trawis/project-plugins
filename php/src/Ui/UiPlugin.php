<?php

declare(strict_types=1);

namespace Trawis\Base\Ui;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class UiPlugin extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $router->get('/base/{name}', [UiController::class, 'file'])->whereIn('name', array_keys(Assets::TYPES))->name('base.ui.file');
        $router->get('/js/{version}/{name}', [UiController::class, 'module'])->where(['version' => '[0-9a-f]{16}', 'name' => '(?:base/)?[a-z0-9-]+\\.js'])->name('base.ui.module');
    }
}
