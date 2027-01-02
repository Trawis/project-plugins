<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

use Closure;
use Throwable;

/** The first code of every request: opens the installer when something has to be finished, otherwise the app. */
final class FrontController
{
    public function __construct(private readonly AppInstall $app) {}

    /** @param  Closure(): void  $start  loads Composer and Laravel and answers the request */
    public function run(Closure $start): void
    {
        ini_set('display_errors', '0');
        header_remove('X-Powered-By');
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $reading = in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true);
        if ($path === '/install') {
            (new SetupPage($this->app, $_SERVER))->respond();

            return;
        }
        if (in_array($path, ['/install.php', '/installer.html'], true)) {
            // Addresses of earlier versions.
            $reading ? header('Location: /install', true, 302) : http_response_code(404);

            return;
        }
        try {
            $lock = $this->app->installation->lock(LOCK_SH);
            $ready = $this->app->installation->state()->mode === SetupMode::Ready;
        } catch (Throwable) {
            $this->wait($path, 'busy');

            return;
        }
        if (! $ready) {
            $this->app->installation->unlock($lock);
            // Only pages lead to the installer. A calendar app or a script would take its page for the file it asked for.
            if ($reading && ! str_starts_with($path, '/api/') && ! preg_match('/\.(?!php$|html$)[a-z0-9]+$/i', $path)) {
                header('Cache-Control: no-store');
                header('X-Robots-Tag: noindex, nofollow');
                header('Location: /install', true, 302);

                return;
            }
            $this->wait($path, 'requirements');

            return;
        }
        try {
            $start();
        } finally {
            $this->app->installation->unlock($lock);
        }
    }

    private function wait(string $path, string $reason): void
    {
        $text = (new SetupTexts($this->app->language()))->get($reason === 'busy' ? 'busy' : 'finish');
        http_response_code(503);
        header('Cache-Control: no-store');
        header('Retry-After: 10');
        if (str_starts_with($path, '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['code' => 'setup_required', 'message' => $text, 'next' => '/install'], JSON_UNESCAPED_UNICODE);

            return;
        }
        header('Content-Type: text/plain; charset=utf-8');
        echo $text;
    }
}
