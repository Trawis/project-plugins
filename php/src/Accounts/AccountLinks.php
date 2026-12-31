<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Links that work once: recovery of a password and activation of an account. Only the hash of the token is stored. */
class AccountLinks
{
    public const RECOVERY = 'recovery';

    public const INVITATION = 'invitation';

    public function __construct(private readonly Accounts $accounts) {}

    /** The token follows #, a part of the address that browsers don't send, so it stays out of server logs. */
    public static function url(string $purpose, string $token): string
    {
        return rtrim((string) config('app.url'), '/').($purpose === self::INVITATION ? '/activate' : '/reset-password').'#token='.$token;
    }

    /** A pasted link counts too, for people without JavaScript. Links from before may have ?token=. */
    public static function token(mixed $input): string
    {
        $token = is_string($input) && strlen($input) <= 1000 ? (string) preg_replace('/^.*[#?]token=/s', '', trim($input)) : '';

        return preg_match('/^[a-f0-9]{64}$/D', $token) ? $token : '';
    }

    /**
     * Replaces the earlier link of the same kind only when $deliver returns true, so a failed message leaves the old link valid.
     *
     * @param  Closure(string): bool  $deliver  receives the address of the new link
     */
    public function issue(Model&Authenticatable $account, string $purpose, int $minutes, Closure $deliver): bool
    {
        $token = bin2hex(random_bytes(32));
        $stamp = self::stamp($account);
        if (! $deliver(self::url($purpose, $token))) {
            return false;
        }

        return DB::transaction(function () use ($account, $purpose, $minutes, $token, $stamp): bool {
            // The account can have changed while the message was on its way.
            $fresh = $this->accounts->byId($account->getAuthIdentifier(), true);
            if ($fresh === null || ! hash_equals($stamp, self::stamp($fresh))) {
                return false;
            }
            DB::table('base_account_links')->updateOrInsert(['account_id' => (string) $account->getAuthIdentifier(), 'purpose' => $purpose], [
                'token_hash' => hash('sha256', $token), 'stamp' => $stamp, 'expires_at' => now('UTC')->addMinutes($minutes)->toDateTimeString(), 'created_at' => now('UTC')->toDateTimeString(),
            ]);

            return true;
        });
    }

    public function usable(string $purpose, string $token): bool
    {
        return $this->account($purpose, $token) !== null;
    }

    /** @return (Model&Authenticatable)|null the account that a valid link belongs to */
    public function account(string $purpose, string $token, bool $lock = false): ?Model
    {
        $link = $token === '' ? null : DB::table('base_account_links')->where('token_hash', hash('sha256', $token))->where('purpose', $purpose)
            ->where('expires_at', '>', now('UTC')->toDateTimeString())->when($lock, static fn ($query) => $query->lockForUpdate())->first();
        if ($link === null) {
            return null;
        }
        $account = $this->accounts->byId((string) $link->account_id, $lock);

        return $account !== null && hash_equals((string) $link->stamp, self::stamp($account)) ? $account : null;
    }

    /** Expired invitations stay, one per account, so that administrators see which people never answered. */
    public function prune(): int
    {
        return DB::table('base_account_links')->where('purpose', self::RECOVERY)->where('expires_at', '<', now('UTC')->toDateTimeString())->delete();
    }

    /** Both apps used this formula before the base, so their earlier links can be taken over. */
    public static function stamp(Model&Authenticatable $account): string
    {
        return hash('sha256', $account->getAttribute('email')."\0".$account->getAuthPassword());
    }
}
