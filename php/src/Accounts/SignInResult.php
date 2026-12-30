<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

enum SignInResult: string
{
    case Ok = 'ok';
    /** Unknown address, wrong password or an inactive account: always the same answer. */
    case Refused = 'refused';
    case TooMany = 'too_many';
    case Captcha = 'captcha';

    public function text(): string
    {
        return (string) __('base::accounts.sign_in.'.$this->value);
    }
}
