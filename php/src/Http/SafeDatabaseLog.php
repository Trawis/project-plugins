<?php

declare(strict_types=1);

namespace Trawis\Base\Http;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Support\Facades\Log;
use PDOException;
use Throwable;

/**
 * Database errors carry what people entered: Laravel puts the bound values into the message, and the
 * database repeats a duplicate value. Only the statement, the code and the place are logged.
 */
final class SafeDatabaseLog
{
    public static function register(Handler $handler): void
    {
        $handler->reportable(static function (Throwable $error): bool {
            for ($cause = $error; $cause !== null; $cause = $cause->getPrevious()) {
                if ($cause instanceof PDOException) {
                    Log::error('Database query failed.', array_filter([
                        'exception' => $error::class,
                        'code' => $cause->getCode(),
                        'sql' => $cause instanceof QueryException ? $cause->getSql() : null,
                        'at' => $error->getFile().':'.$error->getLine(),
                    ], static fn (mixed $value): bool => $value !== null));

                    return false;
                }
            }

            return true;
        });
    }
}
