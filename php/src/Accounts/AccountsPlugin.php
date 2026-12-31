<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Illuminate\Http\Response;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class AccountsPlugin extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $root = dirname(__DIR__, 2);
        $this->loadMigrationsFrom($root.'/database/migrations/accounts');
        $router->aliasMiddleware('base.signed-in', RequireSignIn::class);
        if (! config('base.accounts.pages.layout')) {
            return;
        }
        $router->get('/base/accounts.js', static fn (): Response => new Response((string) file_get_contents($root.'/resources/js/accounts.js'), 200, ['Content-Type' => 'text/javascript; charset=utf-8', 'Cache-Control' => 'no-cache']))->name('base.accounts.script');
        $router->middleware((array) config('base.accounts.pages.middleware'))->group(static function (Router $router): void {
            $router->get('/forgot-password', [RecoveryController::class, 'request'])->name('password.request');
            $router->post('/forgot-password', [RecoveryController::class, 'send'])->middleware('throttle:10,15,base-recovery:')->name('password.email');
            $router->get('/reset-password', [RecoveryController::class, 'reset'])->name('password.reset');
            $router->post('/reset-password', [RecoveryController::class, 'store'])->middleware('throttle:10,15,base-reset:')->name('password.update');
            if (config('base.accounts.invitations')) {
                $router->get('/activate', [RecoveryController::class, 'activate'])->name('account.activate');
                $router->post('/activate', [RecoveryController::class, 'store'])->middleware('throttle:10,15,base-reset:')->name('account.activate.store');
            }
        });
    }
}
