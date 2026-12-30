<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireJsonBody
{
    public const LIMIT = 65536;

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            if (strtolower(trim(explode(';', (string) $request->headers->get('Content-Type'))[0])) !== 'application/json') {
                throw RequestRefused::because(415, 'invalid_request');
            }
            // The declared length can be missing or wrong, so the real one counts too.
            if ((int) $request->headers->get('Content-Length') > self::LIMIT || strlen($request->getContent()) > self::LIMIT) {
                throw RequestRefused::because(413, 'request_too_large');
            }
        }

        return $next($request);
    }
}
