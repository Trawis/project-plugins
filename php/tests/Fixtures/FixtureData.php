<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Fixtures;

use Illuminate\Support\Facades\DB;
use Trawis\Base\Http\RequestRefused;
use Trawis\Base\Privacy\PersonalData;

final class FixtureData implements PersonalData
{
    public static bool $refuse = false;

    public function copy(string $account): array
    {
        return ['account' => ['name' => 'Željka']];
    }

    public function remove(string $account): void
    {
        DB::table('people')->where('id', $account)->update(['name' => 'Removed']);
        if (self::$refuse) {
            throw RequestRefused::because(409, 'account_active');
        }
    }
}
