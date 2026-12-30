@extends($layout)
@section('title', __("base::accounts.page.$mode"))
@section('content')
    <section class="account-page">
        <h1>{{ __("base::accounts.page.$mode") }}</h1>
        @if ($error !== '')
            <p class="notice error" role="alert">{{ $error }}</p>
        @endif
        @if ($message !== '')
            <p class="notice" role="status">{{ $message }}</p>
        @elseif (!$available)
            <p class="notice">{{ __('base::accounts.recovery.off') }}</p>
        @elseif ($mode === 'request')
            <form method="post" action="{{ route('password.email') }}">
                @csrf
                <label for="account-email">{{ __('base::accounts.field.email') }}</label>
                <input id="account-email" type="email" name="email" maxlength="254" autocomplete="username" required>
                @if ($siteKey !== '')
                    <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-action="{{ config('base.accounts.captcha.recovery') }}"></div>
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                @endif
                <button type="submit">{{ __('base::accounts.button.request') }}</button>
            </form>
        @else
            <form method="post" action="{{ route($mode === 'activate' ? 'account.activate.store' : 'password.update') }}" data-account-link>
                @csrf
                @if ($token !== '')
                    <input type="hidden" name="token" value="{{ $token }}">
                @else
                    {{-- accounts.js fills in and hides this field when the page was opened through a link. --}}
                    <div data-account-link-field>
                        <label for="account-link">{{ __('base::accounts.field.link') }}</label>
                        <input id="account-link" type="text" name="token" autocomplete="off" required>
                    </div>
                @endif
                <label for="account-password">{{ __('base::accounts.field.password') }}</label>
                <input id="account-password" type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required aria-describedby="account-password-help">
                <small id="account-password-help">{{ __('base::accounts.password_help') }}</small>
                <label for="account-password-confirmation">{{ __('base::accounts.field.password_confirmation') }}</label>
                <input id="account-password-confirmation" type="password" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
                <button type="submit">{{ __("base::accounts.button.$mode") }}</button>
            </form>
            <script src="{{ route('base.accounts.script') }}"></script>
        @endif
        <p><a href="{{ $signIn }}">{{ __('base::accounts.back') }}</a></p>
    </section>
@endsection
