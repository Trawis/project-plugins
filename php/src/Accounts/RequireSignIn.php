<?php

declare(strict_types=1);

namespace Trawis\Base\Accounts;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireSignIn
{
    public function __construct(private readonly Accounts $accounts) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->accounts->current() === null) {
            throw new AuthenticationException('Unauthenticated.', redirectTo: (string) config('base.accounts.pages.sign_in'));
        }

        return $next($request);
    }
}
