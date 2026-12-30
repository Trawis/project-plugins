<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class HttpPlugin extends ServiceProvider
{
    public function boot(Router $router): void
    {
        // First in line, so that refused requests and error pages get the headers too.
        $this->app->make(Kernel::class)->prependMiddleware(SecurityHeaders::class);
        $router->aliasMiddleware('base.origin', RequireOwnOrigin::class);
        $router->aliasMiddleware('base.json', RequireJsonBody::class);

        // Stack traces must not contain passwords or search texts.
        ini_set('zend.exception_ignore_args', '1');
        $this->app->afterResolving(Handler::class, SafeDatabaseLog::register(...));
        // Last in the list, so an app can still have its own error pages.
        $paths = (array) config('view.paths');
        config(['view.paths' => [...$paths, dirname(__DIR__, 2).'/resources/views']]);
    }
}
