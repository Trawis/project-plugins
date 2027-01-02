<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;
use Trawis\Base\Audit\Audit;
use Trawis\Base\Locale\Dates;
use Trawis\Base\Mail\TextMail;

/** The app's own table of people: which model it is and who may sign in comes from "accounts" in config/base.php. */
class Accounts
{
    private const STAMP = 'base.stamp';

    /** Changes of an existing password. The owner gets a message, in case it was somebody else. */
    private const CHANGED = ['password.change', 'password.recover', 'password.set'];

    /** @return Builder<covariant Model> */
    public function query(): Builder
    {
        $model = config('base.accounts.model');
        if (! is_string($model) || ! is_subclass_of($model, Model::class) || ! is_subclass_of($model, Authenticatable::class)) {
            throw new LogicException('Set accounts.model in config/base.php to the model of the app\'s accounts.');
        }

        return $model::query()->where((array) config('base.accounts.where'));
    }

    /** @return (Model&Authenticatable)|null */
    public function byEmail(string $email, bool $lock = false): ?Model
    {
        $email = self::email($email);

        /** @var (Model&Authenticatable)|null */
        return $email === '' ? null : $this->query()->where('email', $email)->when($lock, static fn (Builder $query) => $query->lockForUpdate())->first();
    }

    /** @return (Model&Authenticatable)|null */
    public function byId(string|int $id, bool $lock = false): ?Model
    {
        /** @var (Model&Authenticatable)|null */
        return $this->query()->whereKey($id)->when($lock, static fn (Builder $query) => $query->lockForUpdate())->first();
    }

    public static function email(string $email): string
    {
        $email = mb_strtolower(trim($email));

        return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    public function active(Model $account): bool
    {
        return (bool) $account->getAttribute((string) config('base.accounts.active'));
    }

    /** Signs in and gives the session a new id. */
    public function signIn(Model&Authenticatable $account): void
    {
        $this->guard()->login($account);
        session()->regenerate();
        $this->remember($account);
    }

    /** Binds the session to the current password and rights; a change of any of them ends it. */
    public function remember(Model&Authenticatable $account): void
    {
        session()->put(self::STAMP, $this->stamp($account));
    }

    public function signOut(): void
    {
        $this->guard()->logout();
        session()->invalidate();
        session()->regenerateToken();
    }

    /** The signed-in account, or null when the session ended or the account changed since. */
    public function current(): (Model&Authenticatable)|null
    {
        $account = $this->guard()->user();
        if (! $account instanceof Model) {
            return null;
        }
        $stamp = session()->get(self::STAMP);
        if ($this->active($account) && is_string($stamp) && hash_equals($this->stamp($account), $stamp)) {
            return $account;
        }
        $this->signOut();

        return null;
    }

    /** For the signed-in person: other sessions end, this one stays. */
    public function changePassword(Model&Authenticatable $account, #[\SensitiveParameter] string $current, #[\SensitiveParameter] mixed $password, #[\SensitiveParameter] mixed $confirmation): void
    {
        if (! Passwords::matches($current, $account->getAuthPassword())) {
            throw PasswordRefused::current();
        }
        $this->storePassword($account, Passwords::hash($password, $confirmation, (string) $account->getAttribute('email')), 'password.change');
        $this->remember($account);
    }

    /** @param  array<string, mixed>  $more  further columns to change together with the password */
    public function storePassword(Model&Authenticatable $account, string $hash, string $action, array $more = []): void
    {
        DB::transaction(static function () use ($account, $hash, $action, $more): void {
            $account->forceFill([$account->getAuthPasswordName() => $hash] + $more)->save();
            DB::table('base_account_links')->where('account_id', (string) $account->getAuthIdentifier())->delete();
            Audit::note($action, 'account', $account->getAuthIdentifier(), actorId: Auth::guard(config('base.accounts.guard'))->id() ?? $account->getAuthIdentifier());
            if (in_array($action, self::CHANGED, true)) {
                $address = (string) $account->getAttribute('email');
                DB::afterCommit(static fn () => defer(static fn () => self::tellOwner($address), always: true));
            }
        });
    }

    private static function tellOwner(string $address): void
    {
        $mail = app(TextMail::class);
        if (! in_array('mail', (array) config('base.plugins'), true) || ! $mail->enabled()) {
            return;
        }
        $texts = ['app' => (string) config('app.name'), 'time' => Dates::dateTime(now('UTC')), 'url' => rtrim((string) config('app.url'), '/')];
        $mail->send($address, (string) __('base::accounts.changed.subject', $texts), (string) __('base::accounts.changed.body', $texts));
    }

    private function stamp(Model&Authenticatable $account): string
    {
        $parts = [(string) $account->getAuthIdentifier(), $account->getAuthPassword()];
        foreach (['email', ...(array) config('base.accounts.ends_session')] as $column) {
            $parts[] = (string) $account->getAttribute($column);
        }

        return hash_hmac('sha256', implode("\0", $parts), (string) config('app.key'));
    }

    private function guard(): StatefulGuard
    {
        return Auth::guard(config('base.accounts.guard'));
    }
}
