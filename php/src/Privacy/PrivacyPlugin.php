<?php

declare(strict_types=1);

namespace Trawis\Base\Privacy;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;

final class PrivacyPlugin extends ServiceProvider
{
    public function register(): void
    {
        $notice = config('base.privacy.notice');
        if (is_string($notice) && is_subclass_of($notice, Notice::class)) {
            $this->app->bind(Notice::class, $notice);
        }
    }

    public function boot(Router $router): void
    {
        $layout = config('base.privacy.layout');
        if ($layout === null || ! $this->app->bound(Notice::class)) {
            return;
        }
        $router->get((string) config('base.privacy.path'), static fn (Notice $notice): View => ViewFactory::file(dirname(__DIR__, 2).'/resources/views/privacy/page.blade.php', $notice->page() + ['layout' => $layout]))
            ->middleware((array) config('base.privacy.middleware'))->name('base.privacy');
    }
}
