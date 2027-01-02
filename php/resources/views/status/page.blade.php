@extends($layout)
@section('title', __('base::status.title'))
@section('content')
    @php($time = static fn (mixed $value): string => $value === null ? '–' : \Trawis\Base\Locale\Dates::dateTime($value))
    <section class="status-page {{ config('base.status.class') }}">
        <h1>{{ __('base::status.title') }}</h1>
        @if (session('message'))
            <p class="notice" role="status">{{ session('message') }}</p>
        @endif
        @if (session('problem'))
            <p class="notice error" role="alert">{{ session('problem') }}</p>
        @endif
        <h2>{{ __('base::status.warnings') }}</h2>
        @forelse ($warnings as $warning)
            <p class="notice error">{{ $warning }}</p>
        @empty
            <p>{{ __('base::status.no_warnings') }}</p>
        @endforelse
        @if ($tasks !== [])
            <h2>{{ __('base::status.tasks') }}</h2>
            <div class="table-scroll" tabindex="0">
                <table>
                    <thead><tr><th scope="col">{{ __('base::status.task.name') }}</th><th scope="col">{{ __('base::status.task.state') }}</th><th scope="col">{{ __('base::status.task.started') }}</th><th scope="col">{{ __('base::status.task.succeeded') }}</th></tr></thead>
                    <tbody>
                        @foreach ($tasks as $name => $task)
                            <tr data-task="{{ $name }}" data-state="{{ $task['state']->value }}"><th scope="row">{{ $task['label'] }}</th><td>{{ $task['state']->text() }}</td><td>{{ $time($task['started_at']) }}</td><td>{{ $time($task['succeeded_at']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($mail !== null)
            <h2>{{ __('base::status.mail.title') }}</h2>
            @if ($mail !== '')
                <p>{{ $mail }}</p>
            @else
                <form method="post" action="{{ route('base.status.mail', absolute: false) }}">
                    @csrf
                    <p>{{ __('base::status.mail.help') }}</p>
                    <button type="submit">{{ __('base::status.mail.send') }}</button>
                </form>
            @endif
        @endif
        @if ($backup !== null)
            <h2 id="backup">{{ __('base::backup.title') }}</h2>
            @if (! $backup['possible'])
                <p>{{ __('base::backup.no_zip') }}</p>
            @else
                <form method="post" action="{{ route('base.backup', absolute: false) }}" data-backup>
                    @csrf
                    <p>{{ __('base::backup.help') }}</p>
                    <p>{{ $backup['last'] === null ? __('base::backup.never') : __('base::backup.last', ['time' => $time($backup['last'])]) }}</p>
                    <p class="notice">{{ __('base::backup.secret') }}</p>
                    <label>{{ __('base::backup.password') }}
                        <input type="password" name="password" maxlength="72" autocomplete="current-password" required></label>
                    <button type="submit">{{ __('base::backup.download') }}</button>
                </form>
            @endif
        @endif

        <h2>{{ __('base::status.errors') }}</h2>
        @if ($errors === [])
            <p>{{ __('base::status.no_errors') }}</p>
        @else
            <p>{{ __('base::status.errors_help') }}</p>
            <ul class="status-errors">
                @foreach ($errors as $error)
                    <li><time datetime="{{ $error['at']->toIso8601String() }}">{{ $time($error['at']) }}</time>@if ($error['count'] > 1) · {{ $error['count'] }}×@endif<br>{{ $error['message'] }}@if ($error['place'] !== '')<br><small>{{ $error['place'] }}</small>@endif</li>
                @endforeach
            </ul>
        @endif
        @if ($log !== null)
            <h2>{{ __('base::status.log.title') }}</h2>
            @if ($log === [])
                <p>{{ __('base::status.log.empty') }}</p>
            @else
                <div class="table-scroll" tabindex="0">
                    <table>
                        <thead><tr><th scope="col">{{ __('base::status.log.when') }}</th><th scope="col">{{ __('base::status.log.who') }}</th><th scope="col">{{ __('base::status.log.what') }}</th><th scope="col">{{ __('base::status.log.about') }}</th></tr></thead>
                        <tbody>
                            @foreach ($log as $entry)
                                <tr><td>{{ $time($entry['at']) }}</td><td>{{ $entry['who'] }}</td><td>{{ $entry['what'] }}@if ($entry['count'] > 1) ({{ $entry['count'] }}×)@endif</td><td>{{ $entry['about'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
        <h2>{{ __('base::status.versions') }}</h2>
        <dl class="status-versions">
            @foreach ($versions as $name => $version)
                <dt>{{ $name === 'app' ? config('app.name') : __("base::status.version.$name") }}</dt><dd>{{ $version }}</dd>
            @endforeach
        </dl>
    </section>
@endsection
