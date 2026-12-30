<?php

declare(strict_types=1);

namespace Trawis\Base\Pwa;

use Illuminate\Http\Response;

final class PwaController
{
    private const FILES = __DIR__.'/../../resources/pwa/';

    public function manifest(): Response
    {
        $name = (string) config('app.name');

        return $this->file((string) json_encode([
            'id' => '/',
            'name' => $name,
            'short_name' => mb_substr($name, 0, 24),
            'lang' => str_replace('_', '-', app()->getLocale()),
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => config('base.pwa.background_color'),
            'theme_color' => config('base.pwa.theme_color'),
            'icons' => array_map(static fn (int $size): array => ['src' => "/pwa-icon-{$size}.png", 'sizes' => "{$size}x{$size}", 'type' => 'image/png'], [192, 512]),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'application/manifest+json');
    }

    public function worker(): Response
    {
        $worker = (string) file_get_contents(self::FILES.'worker.js');
        if (config('base.pwa.push.enabled')) {
            $settings = json_encode(['title' => (string) config('app.name'), 'icon' => config('base.pwa.push.icon'), 'renew' => config('base.pwa.push.renew_url'), 'key' => config('base.pwa.push.vapid.publicKey')], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
            $worker .= "\nconst PUSH = {$settings};\n".file_get_contents(self::FILES.'push-worker.js');
        }

        return $this->file($worker, 'text/javascript; charset=utf-8');
    }

    public function register(): Response
    {
        return $this->file((string) file_get_contents(self::FILES.'register.js'), 'text/javascript; charset=utf-8');
    }

    public function icon(string $size): Response
    {
        $path = config('base.pwa.icons.'.$size);
        abort_unless(is_string($path) && is_file($path), 404);

        return $this->file((string) file_get_contents($path), 'image/png');
    }

    private function file(string $content, string $type): Response
    {
        abort_unless((bool) config('base.pwa.enabled'), 404);

        // A new version of the worker or the manifest must reach browsers at once.
        return new Response($content, 200, ['Content-Type' => $type, 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
