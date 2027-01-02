<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Illuminate\Support\Facades\Cache;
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

    /** What the last message took, so that an unknown address can take as long. */
    private const SECONDS = 'base-recovery-seconds';

    /**
     * Says nothing about whether the address is known, also not through the time it takes. The page answers before it calls this;
     * waiting helps on servers that keep the connection open until everything is done.
     */
    public function request(string $email): void
    {
        $account = $this->accounts->byEmail($email);
        $limit = 'base-recovery:'.hash('sha256', mb_strtolower(trim($email)));
        if (RateLimiter::tooManyAttempts($limit, 3)) {
            return;
        }
        RateLimiter::hit($limit, 60 * (int) config('base.accounts.limits.minutes'));
        $started = microtime(true);
        if ($account === null || ! $this->accounts->active($account) || (string) $account->getAuthPassword() === '') {
            usleep((int) (1_000_000 * min(15.0, max(0.0, (float) Cache::get(self::SECONDS, 0)))));

            return;
        }
        $minutes = (int) config('base.accounts.recovery_minutes');
        $texts = ['app' => (string) config('app.name'), 'minutes' => $minutes];
        $this->links->issue($account, AccountLinks::RECOVERY, $minutes, fn (string $url): bool => $this->mail->send(
            (string) $account->getAttribute('email'), (string) __('base::accounts.recovery.subject', $texts), (string) __('base::accounts.recovery.body', $texts + ['url' => $url]),
        ) === null);
        Cache::put(self::SECONDS, round(microtime(true) - $started, 3), 86400 * 30);
    }

    /** Uses up a recovery link. All sessions of the account end. */
    public function reset(string $token, #[\SensitiveParameter] mixed $password, #[\SensitiveParameter] mixed $confirmation): bool
    {
        $hash = Passwords::hash($password, $confirmation, (string) $this->links->account(AccountLinks::RECOVERY, $token)?->getAttribute('email'));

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
