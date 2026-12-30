<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Captcha\Turnstile;

/** Sign-in with an e-mail address and a password. */
class SignIn
{
    public function __construct(private readonly Accounts $accounts, private readonly Request $request, private readonly Turnstile $captcha) {}

    public function attempt(string $email, #[\SensitiveParameter] string $password, mixed $captcha = null): SignInResult
    {
        $limits = (array) config('base.accounts.limits');
        $seconds = 60 * (int) $limits['minutes'];
        $ip = (string) $this->request->ip();
        $address = 'base-sign-in-ip:'.hash('sha256', $ip);
        $pair = 'base-sign-in-pair:'.hash('sha256', mb_strtolower(trim($email)).'|'.$ip);
        $account = 'base-sign-in-account:'.hash('sha256', mb_strtolower(trim($email)));
        if (RateLimiter::tooManyAttempts($address, (int) $limits['address'])) {
            return SignInResult::TooMany;
        }
        RateLimiter::hit($address, $seconds);
        // Before the other limits, so that refused challenges can't lock anybody out.
        if (! $this->captcha->verify($captcha, (string) config('base.accounts.captcha.sign_in'), $ip)) {
            return SignInResult::Captcha;
        }
        if (RateLimiter::tooManyAttempts($pair, (int) $limits['pair']) || RateLimiter::tooManyAttempts($account, (int) $limits['account'])) {
            return SignInResult::TooMany;
        }
        RateLimiter::hit($pair, $seconds);
        $found = $this->accounts->byEmail($email);
        if (! Passwords::matches($password, $found?->getAuthPassword()) || $found === null || ! $this->accounts->active($found)) {
            // Only wrong passwords count against the account, so requests alone can't lock it.
            RateLimiter::hit($account, $seconds);

            return SignInResult::Refused;
        }
        if (Hash::needsRehash($found->getAuthPassword())) {
            $found->forceFill([$found->getAuthPasswordName() => Hash::make($password)])->save();
        }
        $this->accounts->signIn($found);
        RateLimiter::clear($pair);
        RateLimiter::clear($account);
        Audit::note('sign_in', 'account', $found->getAuthIdentifier());

        return SignInResult::Ok;
    }
}
