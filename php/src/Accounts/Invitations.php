<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Mail\MailFailure;
use Trawis\Base\Mail\TextMail;

/** New people choose their own password through a link. An account waits for its activation while it has no password. */
class Invitations
{
    public function __construct(private readonly Accounts $accounts, private readonly AccountLinks $links, private readonly TextMail $mail) {}

    /**
     * Sends a new link. The earlier one stays valid when this one can't be sent.
     *
     * @return MailFailure|null null when the message was handed over
     */
    public function send(Model&Authenticatable $account, string $name): ?MailFailure
    {
        return $this->alone($account, function () use ($account, $name): ?MailFailure {
            $failure = null;
            $texts = ['app' => (string) config('app.name'), 'name' => $name, 'hours' => (int) config('base.accounts.invitation_hours')];
            $issued = $this->links->issue($account, AccountLinks::INVITATION, 60 * $texts['hours'], function (string $url) use ($account, $texts, &$failure): bool {
                $failure = $this->mail->send((string) $account->getAttribute('email'), (string) __('base::accounts.invitation.subject', $texts), (string) __('base::accounts.invitation.body', $texts + ['url' => $url]));

                return $failure === null;
            });
            if ($issued) {
                Audit::note('invitation.send', 'account', $account->getAuthIdentifier());
            }

            return $issued ? null : ($failure ?? throw new RuntimeException('invitation_conflict'));
        });
    }

    /** @return string a link to hand over by other means, for apps without e-mail */
    public function link(Model&Authenticatable $account): string
    {
        return $this->alone($account, function () use ($account): string {
            $link = '';
            $issued = $this->links->issue($account, AccountLinks::INVITATION, 60 * (int) config('base.accounts.invitation_hours'), static function (string $url) use (&$link): bool {
                $link = $url;

                return true;
            });
            if (! $issued) {
                throw new RuntimeException('invitation_conflict');
            }
            Audit::note('invitation.link', 'account', $account->getAuthIdentifier());

            return $link;
        });
    }

    /** Uses up an invitation: the person chooses the first password and the account becomes active. */
    public function accept(string $token, #[\SensitiveParameter] mixed $password, #[\SensitiveParameter] mixed $confirmation): bool
    {
        $hash = Passwords::hash($password, $confirmation, (string) $this->links->account(AccountLinks::INVITATION, $token)?->getAttribute('email'));

        return DB::transaction(function () use ($token, $hash): bool {
            $account = $this->links->account(AccountLinks::INVITATION, $token, true);
            if ($account === null || (string) $account->getAuthPassword() !== '') {
                return false;
            }
            $this->accounts->storePassword($account, $hash, 'account.activate', [(string) config('base.accounts.active') => true]);

            return true;
        });
    }

    /** An administrator sets the first password. Open links end. */
    public function activate(string|int $accountId, #[\SensitiveParameter] mixed $password, #[\SensitiveParameter] mixed $confirmation): void
    {
        $hash = Passwords::hash($password, $confirmation, (string) $this->accounts->byId($accountId)?->getAttribute('email'));
        DB::transaction(function () use ($accountId, $hash): void {
            $account = $this->waiting($this->accounts->byId($accountId, true));
            $this->accounts->storePassword($account, $hash, 'account.activate', [(string) config('base.accounts.active') => true]);
        });
    }

    /**
     * Two people must not issue links for the same account at the same time.
     *
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    private function alone(Model&Authenticatable $account, callable $work): mixed
    {
        $this->waiting($account);
        $lock = Cache::lock('base-invitation:'.$account->getAuthIdentifier(), 60);
        if (! $lock->get()) {
            throw new RuntimeException('invitation_busy');
        }
        try {
            return $work();
        } finally {
            $lock->release();
        }
    }

    private function waiting(?Model $account): Model&Authenticatable
    {
        if (! $account instanceof Authenticatable) {
            throw new RuntimeException('account_missing');
        }

        return (string) $account->getAuthPassword() === '' ? $account : throw new RuntimeException('account_already_active');
    }
}
