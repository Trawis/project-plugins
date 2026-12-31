<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User;

/** Accounts with text ids and another name for the password column. */
final class Person extends User
{
    use HasUuids;

    protected $table = 'people';

    protected $guarded = [];

    protected $authPasswordName = 'password_hash';

    protected $rememberTokenName = '';

    protected $casts = ['is_active' => 'boolean'];
}
