@extends($layout)
@section('title', __('base::privacy.title'))
@section('content')
    <section class="privacy-page {{ config('base.privacy.class') }}">
        <h1>{{ __('base::privacy.title') }}</h1>
        @if ($draft)
            <p class="notice" role="status">{{ __('base::privacy.draft') }}</p>
        @endif
        @foreach ($sections as $section)
            <h2>{{ $section['title'] }}</h2>
            @foreach ($section['paragraphs'] as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        @endforeach
        <p><a href="/">{{ __('base::privacy.back') }}</a></p>
    </section>
@endsection
