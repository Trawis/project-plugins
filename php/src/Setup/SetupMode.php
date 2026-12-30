<?php

declare(strict_types=1);

namespace Trawis\Base\Setup;

enum SetupMode: string
{
    /** Nothing is configured yet. */
    case Install = 'install';
    /** Configured, but never finished, or installed before installation.json existed. */
    case Adopt = 'adopt';
    /** Another version was uploaded. */
    case Update = 'update';
    /** An upgrade to this version stopped halfway. */
    case Repair = 'repair';
    /** The uploaded version is older than the installed one. */
    case Downgrade = 'downgrade';
    /** Installed, but .env is gone. */
    case Recovery = 'recovery';
    case Ready = 'ready';

    /** The files must be put right by hand; setup would only make it worse. */
    public function blocked(): bool
    {
        return $this === self::Downgrade || $this === self::Recovery;
    }
}
