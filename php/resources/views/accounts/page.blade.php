@extends($layout)
@section('title', __("base::accounts.page.$mode"))
@section('content')
    <section class="account-page {{ config('base.accounts.pages.class') }}">
        <h1>{{ __("base::accounts.page.$mode") }}</h1>
        @if ($error !== '')
            <p class="notice error" role="alert">{{ $error }}</p>
        @endif
        @if ($message !== '')
            <p class="notice" role="status">{{ $message }}</p>
        @elseif (!$available)
            <p class="notice">{{ __('base::accounts.recovery.off') }}</p>
        @elseif (!$form)
            @if ($mode === 'reset')
                <p><a href="{{ route('password.request', absolute: false) }}">{{ __('base::accounts.recovery.again') }}</a></p>
            @endif
        @elseif ($mode === 'request')
            <form method="post" action="{{ route('password.email', absolute: false) }}">
                @csrf
                <label>{{ __('base::accounts.field.email') }}
                    <input type="email" name="email" maxlength="254" autocomplete="username" required></label>
                @if ($siteKey !== '')
                    <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-action="{{ config('base.accounts.captcha.recovery') }}"></div>
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                @endif
                <button type="submit">{{ __('base::accounts.button.request') }}</button>
            </form>
        @else
            <form method="post" action="{{ route($mode === 'activate' ? 'account.activate.store' : 'password.update', absolute: false) }}" data-account-link>
                @csrf
                @if ($token !== '')
                    <input type="hidden" name="token" value="{{ $token }}">
                @else
                    {{-- accounts.js fills in and hides this field when the page was opened through a link. --}}
                    <label data-account-link-field>{{ __('base::accounts.field.link') }}
                        <input type="text" name="token" maxlength="1000" autocomplete="off" required></label>
                @endif
                <label>{{ __('base::accounts.field.password') }}
                    <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required aria-describedby="account-password-help"></label>
                <small id="account-password-help">{{ __('base::accounts.password_help') }}</small>
                <label>{{ __('base::accounts.field.password_confirmation') }}
                    <input type="password" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                <button type="submit">{{ __("base::accounts.button.$mode") }}</button>
            </form>
            <script src="{{ route('base.accounts.script', absolute: false) }}"></script>
        @endif
        <p><a href="{{ $signIn }}">{{ __('base::accounts.back') }}</a></p>
    </section>
@endsection
