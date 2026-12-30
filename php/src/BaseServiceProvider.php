<?php

declare(strict_types=1);

namespace Trawis\Base;

use Illuminate\Support\ServiceProvider;

/** Registers only the plugins that the app lists in config/base.php. */
final class BaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeDefaults();
        foreach (Plugins::providers((array) $this->app['config']->get('base.plugins')) as $provider) {
            $this->app->register($provider);
        }
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'base');
    }

    /** Laravel's mergeConfigFrom() replaces a whole plugin's settings; an app should only have to write the ones it changes. */
    private function mergeDefaults(): void
    {
        $config = $this->app['config'];
        $config->set('base', self::merge(require __DIR__.'/../config/base.php', (array) $config->get('base')));
    }

    /**
     * @param  array<array-key, mixed>  $defaults
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private static function merge(array $defaults, array $values): array
    {
        foreach ($values as $key => $value) {
            $default = $defaults[$key] ?? null;
            $defaults[$key] = is_array($value) && is_array($default) && ! array_is_list($default) ? self::merge($default, $value) : $value;
        }

        return $defaults;
    }
}
