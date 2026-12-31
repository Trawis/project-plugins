<?php

declare(strict_types=1);

namespace Trawis\Base\Cron;

/** Why a task failed. The value is stored, the exit code tells cron. */
enum TaskFailure: string
{
    case Other = 'other';
    case Database = 'database';
    case HttpClient = 'http_client';
    case Data = 'data';
    case Settings = 'settings';
    case NotReady = 'not_ready';

    public function exitCode(): int
    {
        return match ($this) {
            self::Other => 1,
            self::Database => 2,
            self::HttpClient => 3,
            self::Data => 4,
            self::Settings => 5,
            self::NotReady => 6,
        };
    }

    public function output(string $task): string
    {
        return $task.match ($this) {
            self::Other => ' failed. Check the application log.',
            self::Database => ' failed: database unavailable.',
            self::HttpClient => ' failed: required PSR-18 HTTP client is unavailable.',
            self::Data => ' failed: stored data is invalid.',
            self::Settings => ' failed: .env is missing or incomplete in the application root.',
            self::NotReady => ' skipped: installation or upgrade is not finished (or a deployment is running).',
        };
    }
}
