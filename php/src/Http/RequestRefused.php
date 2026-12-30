<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** A request that a shared check stopped. The message is a fixed code that is safe to show. */
final class RequestRefused extends HttpException
{
    public static function because(int $status, string $code): self
    {
        return new self($status, $code);
    }
}
