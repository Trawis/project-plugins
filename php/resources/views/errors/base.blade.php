<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ __("base::errors.$code.title") }} · {{ config('app.name') }}</title>
    {{-- Complete on its own: the app's own styles may be what failed. --}}
    <style>
        :root { color-scheme: light dark }
        body { margin: 0; min-height: 100vh; display: grid; place-content: center; padding: 24px; box-sizing: border-box; font: 16px/1.6 system-ui, sans-serif; background: Canvas; color: CanvasText }
        main { max-width: 32rem }
        h1 { font-size: 1.75rem; line-height: 1.2; margin: 0 0 .5rem }
        a { color: LinkText }
    </style>
</head>
<body>
    <main>
        <h1>{{ __("base::errors.$code.title") }}</h1>
        <p>{{ __("base::errors.$code.text") }}</p>
        <p><a href="/">{{ __('base::errors.home', ['app' => config('app.name')]) }}</a></p>
    </main>
</body>
</html>
