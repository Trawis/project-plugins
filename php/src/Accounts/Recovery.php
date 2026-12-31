<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Trawis\Base\Mail\TextMail;

class Recovery
{
    public function __construct(private readonly Accounts $accounts, private readonly AccountLinks $links, private readonly TextMail $mail) {}

    public function available(): bool
    {
        return $this->mail->enabled();
    }

    /** Says nothing about whether the address is known. */
    public function request(string $email): void
    {
        $account = $this->accounts->byEmail($email);
        $limit = 'base-recovery:'.hash('sha256', mb_strtolower(trim($email)));
        if (RateLimiter::tooManyAttempts($limit, 3)) {
            return;
        }
        RateLimiter::hit($limit, 60 * (int) config('base.accounts.limits.minutes'));
        if ($account === null || ! $this->accounts->active($account) || (string) $account->getAuthPassword() === '') {
            return;
        }
        $minutes = (int) config('base.accounts.recovery_minutes');
        $texts = ['app' => (string) config('app.name'), 'minutes' => $minutes];
        $this->links->issue($account, AccountLinks::RECOVERY, $minutes, fn (string $url): bool => $this->mail->send(
            (string) $account->getAttribute('email'), (string) __('base::accounts.recovery.subject', $texts), (string) __('base::accounts.recovery.body', $texts + ['url' => $url]),
        ) === null);
    }

    /** Uses up a recovery link. All sessions of the account end. */
    public function reset(string $token, #[\SensitiveParameter] mixed $password, #[\SensitiveParameter] mixed $confirmation): bool
    {
        $hash = Passwords::hash($password, $confirmation);

        return DB::transaction(function () use ($token, $hash): bool {
            $account = $this->links->account(AccountLinks::RECOVERY, $token, true);
            if ($account === null || ! $this->accounts->active($account)) {
                return false;
            }
            $this->accounts->storePassword($account, $hash, 'password.recover');

            return true;
        });
    }
}
