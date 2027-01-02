<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use RuntimeException;

/** A new password that breaks the rules, or a wrong current one. The code is safe to show; text() is the message for people. */
final class PasswordRefused extends RuntimeException
{
    public static function rules(): self
    {
        return new self('password_rules');
    }

    public static function common(): self
    {
        return new self('password_common');
    }

    public static function current(): self
    {
        return new self('password_current');
    }

    public function text(): string
    {
        return (string) __('base::accounts.'.$this->getMessage());
    }
}
