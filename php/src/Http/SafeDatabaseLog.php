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
 * database repeats a duplicate value. Only the statement, the code, the place and missing table or column names are logged.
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
                        'message' => ! $cause instanceof QueryException && self::namesOnlySchema($cause) ? $cause->getMessage() : null,
                        'at' => $error->getFile().':'.$error->getLine(),
                    ], static fn (mixed $value): bool => $value !== null));

                    return false;
                }
            }

            return true;
        });
    }

    /** A missing table (42S02) or column (42S22): the message names only that, and it usually means an unfinished upgrade. */
    private static function namesOnlySchema(PDOException $error): bool
    {
        return in_array($error->errorInfo[0] ?? $error->getCode(), ['42S02', '42S22'], true);
    }
}
