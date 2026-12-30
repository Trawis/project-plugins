<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

use RuntimeException;
use Throwable;

/** Setup stopped for a known reason. The key has a text for people in Setup/texts, never a value that somebody entered. */
final class SetupProblem extends RuntimeException
{
    public function __construct(public readonly string $key, public readonly string $detail = '', ?Throwable $previous = null)
    {
        parent::__construct($key.($detail === '' ? '' : ': '.$detail), 0, $previous);
    }
}
