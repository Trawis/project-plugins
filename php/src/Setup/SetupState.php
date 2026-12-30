<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

final class SetupState
{
    /**
     * @param  array{version: string, build: string}  $package
     * @param  array{version: string, build: string}|null  $installed
     * @param  bool  $unfinished  a first installation that stopped halfway, in a database that was empty
     */
    public function __construct(public readonly SetupMode $mode, public readonly array $package, public readonly ?array $installed, public readonly bool $configured, public readonly bool $unfinished) {}

    /** Only an installation that never held data can go without a backup. */
    public function needsBackup(): bool
    {
        return $this->configured && ! $this->unfinished;
    }
}
