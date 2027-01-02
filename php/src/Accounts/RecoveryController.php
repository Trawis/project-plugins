<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use Trawis\Base\Captcha\Turnstile;

/** The pages /forgot-password, /reset-password and /activate, inside the app's own layout. */
final class RecoveryController
{
    public function __construct(private readonly Recovery $recovery, private readonly Invitations $invitations, private readonly AccountLinks $links, private readonly Accounts $accounts, private readonly Turnstile $captcha) {}

    public function request(): Response
    {
        return $this->page('request');
    }

    public function send(Request $request): Response
    {
        if (! $this->recovery->available()) {
            return $this->page('request');
        }
        if (! $this->captcha->verify($request->input('cf-turnstile-response'), (string) config('base.accounts.captcha.recovery'), $request->ip())) {
            return $this->page('request', error: SignInResult::Captcha->text());
        }
        $email = $request->input('email');
        // After the answer: sending takes time, and only for an address that has an account.
        defer(fn () => $this->recovery->request(is_string($email) ? $email : ''), always: true);

        return $this->page('request', message: (string) __('base::accounts.recovery.sent'));
    }

    public function reset(Request $request): Response
    {
        return $this->page('reset', token: AccountLinks::token($request->query('token')));
    }

    public function activate(Request $request): Response
    {
        return $this->page('activate', token: AccountLinks::token($request->query('token')));
    }

    public function store(Request $request): Response|RedirectResponse
    {
        $activating = $request->routeIs('account.activate.store');
        $mode = $activating ? 'activate' : 'reset';
        $token = AccountLinks::token($request->input('token'));
        $invalid = (string) __($activating ? 'base::accounts.invitation.invalid' : 'base::accounts.recovery.invalid');
        if (! $this->links->usable($activating ? AccountLinks::INVITATION : AccountLinks::RECOVERY, $token)) {
            return $this->page($mode, error: $invalid, form: false);
        }
        try {
            $service = $activating ? $this->invitations->accept(...) : $this->recovery->reset(...);
            if (! $service($token, $request->input('password'), $request->input('password_confirmation'))) {
                return $this->page($mode, error: $invalid, form: false);
            }
        } catch (PasswordRefused $refused) {
            return $this->page($mode, token: $token, error: $refused->text());
        }
        $this->accounts->signOut();

        $done = (string) __($activating ? 'base::accounts.invitation.done' : 'base::accounts.recovery.done');

        return config('base.accounts.pages.redirect') ? redirect((string) config('base.accounts.pages.sign_in'))->with('message', $done) : $this->page($mode, message: $done);
    }

    private function page(string $mode, string $token = '', string $message = '', string $error = '', bool $form = true): Response
    {
        $view = View::file(dirname(__DIR__, 2).'/resources/views/accounts/page.blade.php', [
            'layout' => (string) config('base.accounts.pages.layout'), 'mode' => $mode, 'token' => $token, 'message' => $message, 'error' => $error, 'form' => $form,
            'available' => $mode === 'activate' || $this->recovery->available(), 'siteKey' => $mode === 'request' ? $this->captcha->siteKey() : '', 'signIn' => (string) config('base.accounts.pages.sign_in'),
        ]);

        return response($view)->withHeaders(['Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
