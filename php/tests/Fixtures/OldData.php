<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Fixtures;

use Trawis\Base\Status\Warnings;

final class OldData implements Warnings
{
    public function warnings(): array
    {
        return ['Podaci su stari. Preuzmite nove.'];
    }
}
