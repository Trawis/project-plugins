<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** A script or style that PHP sends. With its own version in the address it is kept for a year, else the browser asks each time. */
final class CachedFile
{
    public static function version(string $content): string
    {
        return substr(hash('sha256', $content), 0, 16);
    }

    /** @param  ?bool  $current  whether the address belongs to this content; null compares the version in "?v=" */
    public static function response(Request $request, string $content, string $type, ?bool $current = null): Response
    {
        $version = self::version($content);
        $response = new Response($content, 200, [
            'Content-Type' => $type,
            'Cache-Control' => ($current ?? $request->query('v') === $version) ? 'public, max-age=31536000, immutable' : 'no-cache',
            'X-Robots-Tag' => 'noindex',
        ]);
        $response->setEtag($version);
        $response->isNotModified($request);

        return $response;
    }
}
