<?php

declare(strict_types=1);

namespace Trawis\Base\Ui;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class UiPlugin extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $router->get('/base/{name}', UiController::class)->whereIn('name', array_keys(Assets::TYPES))->name('base.ui.file');
    }
}
