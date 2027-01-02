<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Throwable;

final class HttpPlugin extends ServiceProvider
{
    public function boot(Router $router): void
    {
        // First in line, so that refused requests and error pages get the headers too.
        $this->app->make(Kernel::class)->prependMiddleware(SecurityHeaders::class);
        $router->aliasMiddleware('base.origin', RequireOwnOrigin::class);
        $router->aliasMiddleware('base.json', RequireJsonBody::class);

        TrustedProxies::register();
        // Stack traces must not contain passwords or search texts.
        ini_set('zend.exception_ignore_args', '1');
        $this->app->afterResolving(Handler::class, SafeDatabaseLog::register(...));
        // After the app's own answers, which Laravel registers earlier.
        $this->app->afterResolving(Handler::class, static function (Handler $handler): void {
            $handler->renderable(static fn (Throwable $error, Request $request) => ApiErrors::expected($request) ? ApiErrors::answer($error) : null);
        });
        // Last in the list, so an app can still have its own error pages.
        $paths = (array) config('view.paths');
        config(['view.paths' => [...$paths, dirname(__DIR__, 2).'/resources/views']]);
    }
}
