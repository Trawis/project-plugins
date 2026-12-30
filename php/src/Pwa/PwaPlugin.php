<?php

declare(strict_types=1);

namespace Trawis\Base\Pwa;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class PwaPlugin extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PushClient::class, static fn (Application $app): PushClient => new PushClient((array) $app->make('config')->get('base.pwa.push.vapid')));
    }

    /** The files need no session or cookie, so they are outside every middleware group. */
    public function boot(Router $router): void
    {
        $router->get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('base.pwa.manifest');
        $router->get('/sw.js', [PwaController::class, 'worker'])->name('base.pwa.worker');
        $router->get('/pwa.js', [PwaController::class, 'register'])->name('base.pwa.register');
        $router->get('/pwa-icon-{size}.png', [PwaController::class, 'icon'])->whereIn('size', ['192', '512'])->name('base.pwa.icon');
    }
}
