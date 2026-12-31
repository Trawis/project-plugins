<?php

declare(strict_types=1);

namespace Trawis\Base\Status;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class StatusPlugin extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $health = config('base.status.health');
        if (is_string($health)) {
            $router->get($health, [StatusController::class, 'health'])->name('base.health');
        }
        if (! config('base.status.layout')) {
            return;
        }
        $path = (string) config('base.status.path');
        $router->middleware((array) config('base.status.middleware'))->group(static function (Router $router) use ($path): void {
            $router->get($path, [StatusController::class, 'show'])->name('base.status');
            $router->post($path.'/mail', [StatusController::class, 'testMail'])->middleware('throttle:5,15,base-test-mail:')->name('base.status.mail');
        });
    }
}
