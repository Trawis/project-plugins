<?php

declare(strict_types=1);

namespace Trawis\Base\Locale;

use Illuminate\Contracts\Translation\Translator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Gives the page the same texts that PHP uses. Only the groups that the app lists are public. */
final class TextController
{
    public function script(Request $request): Response
    {
        return $this->cached($request, (string) file_get_contents(dirname(__DIR__, 2).'/resources/js/locale.js'), 'text/javascript; charset=utf-8');
    }

    public function texts(Request $request, Translator $translator, string $language): Response
    {
        abort_unless(in_array($language, (array) config('base.locale.available'), true), 404);
        $texts = [];
        foreach ((array) config('base.locale.browser') as $group) {
            $lines = $translator->get($group, [], $language);
            $texts[$group] = is_array($lines) ? $lines : [];
        }

        return $this->cached($request, (string) json_encode($texts, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT), 'application/json');
    }

    /** The browser asks each time and gets an empty answer when nothing changed. */
    private function cached(Request $request, string $content, string $type): Response
    {
        $response = new Response($content, 200, ['Content-Type' => $type, 'Cache-Control' => 'no-cache', 'X-Robots-Tag' => 'noindex']);
        $response->setEtag(hash('sha256', $content));
        $response->isNotModified($request);

        return $response;
    }
}
