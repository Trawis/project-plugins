<?php

declare(strict_types=1);

namespace Trawis\Base\Locale;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;

final class LocalePlugin extends ServiceProvider
{
    public function register(): void
    {
        // Between Laravel's texts and the app's: later folders win, so an app can still change every text.
        $this->app->extend('translation.loader', static function (FileLoader $loader, Application $app): FileLoader {
            $paths = $loader->paths();

            return new FileLoader($app->make('files'), [...array_slice($paths, 0, 1), dirname(__DIR__, 2).'/lang/laravel', ...array_slice($paths, 1)]);
        });
    }

    public function boot(Router $router): void
    {
        config(['app.fallback_locale' => config('base.locale.default')]);
        // Before other checks, so that their answers are in the right language too.
        $this->app->make(Kernel::class)->prependMiddleware(ChooseLanguage::class);
        $router->get('/base/locale.js', [TextController::class, 'script'])->name('base.locale.script');
        $router->get('/base/texts/{language}.json', [TextController::class, 'texts'])->name('base.locale.texts');
    }
}
