<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Trawis\Base\Settings\AppUrl;

/** Requests that change something must come from the app's own address. For APIs that sign in with a cookie. */
final class RequireOwnOrigin
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            $own = AppUrl::canonical((string) config('app.url'));
            if ($own === '' || ! hash_equals($own, (string) $request->headers->get('Origin', ''))) {
                throw RequestRefused::because(403, 'not_allowed');
            }
        }

        return $next($request);
    }
}
