<?php

declare(strict_types=1);

namespace Trawis\Base\Locale;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The visitor's saved choice, then the browser's language, then the app's default. */
final class ChooseLanguage
{
    /** Written by the page itself and not secret, so it is not encrypted. */
    public const COOKIE = 'language';

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $available = (array) config('base.locale.available');
        $default = (string) config('base.locale.default');
        $saved = $request->cookies->get(self::COOKIE);
        // The default comes first, because the browser's list may name no available language.
        $language = in_array($saved, $available, true) ? $saved : ($request->getPreferredLanguage(array_values(array_unique([$default, ...$available]))) ?? $default);
        app()->setLocale(count($available) > 1 ? $language : $default);

        $response = $next($request);
        if (count($available) > 1) {
            $response->setVary(['Accept-Language', 'Cookie'], false);
        }

        return $response;
    }
}
