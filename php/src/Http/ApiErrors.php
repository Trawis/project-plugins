<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The one format of every failed API request: {"code": "conflict", "message": "Text for people", "errors": {"field": ["…"]}}.
 * Programs decide by "code", people read "message". "errors" is there only when single fields are wrong.
 */
final class ApiErrors
{
    private const STATUS = [400 => 'invalid_request', 401 => 'not_authenticated', 403 => 'not_allowed', 404 => 'not_found', 405 => 'method_not_allowed',
        413 => 'request_too_large', 415 => 'invalid_request', 419 => 'page_expired', 422 => 'invalid', 429 => 'rate_limited', 503 => 'unavailable'];

    public static function expected(Request $request): bool
    {
        return $request->expectsJson() || $request->is(...(array) config('base.http.api'));
    }

    /**
     * @param  array<string, list<string>>  $errors  field => messages
     * @param  array<string, mixed>  $more  further values for the page, for example the reason of a failed message
     * @param  array<string, string>  $headers
     */
    public static function response(int $status, string $code, array $errors = [], array $more = [], array $headers = [], ?string $message = null): JsonResponse
    {
        $body = ['code' => $code, 'message' => $message ?? self::text($code)] + ($errors === [] ? [] : ['errors' => $errors]) + $more;

        return new JsonResponse($body, $status, ['Cache-Control' => 'no-store, private'] + $headers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Never shows the text of an unexpected failure: it can hold private data. */
    public static function answer(Throwable $error): JsonResponse
    {
        if ($error instanceof ValidationException) {
            // Laravel's summary: the first message, and how many more there are.
            return self::response($error->status, 'invalid', $error->errors(), message: $error->getMessage());
        }
        if ($error instanceof RequestRefused) {
            return self::response($error->getStatusCode(), $error->getMessage(), headers: $error->getHeaders());
        }
        $status = match (true) {
            $error instanceof AuthenticationException => 401,
            $error instanceof AuthorizationException => 403,
            $error instanceof HttpExceptionInterface => $error->getStatusCode(),
            default => 500,
        };

        return self::response($status, self::STATUS[$status] ?? 'request_failed', headers: $error instanceof HttpExceptionInterface ? $error->getHeaders() : []);
    }

    /** The app's text for a code, else the shared one, else a general sentence. */
    public static function text(string $code): string
    {
        foreach (["errors.{$code}", "base::errors.codes.{$code}"] as $key) {
            if (Lang::has($key) && is_string($text = Lang::get($key))) {
                return $text;
            }
        }

        return (string) __('base::errors.codes.request_failed');
    }
}
