<?php

declare(strict_types=1);

namespace Trawis\Base\Status;

/** What an app itself wants to tell administrators on the status page. */
interface Warnings
{
    /** @return list<string> one sentence each: what is wrong and what to do */
    public function warnings(): array;
}
