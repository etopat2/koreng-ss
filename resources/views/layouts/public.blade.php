<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#23405F">
        <meta name="description" content="{{ setting('school.name', 'Koreng Secondary School') }}, {{ setting('school.district', 'Bukedea District') }}, Uganda. {{ setting('brand.tagline', 'Unity Fosters Change') }}.">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ trim($__env->yieldContent('title', config('app.name'))) }}">
        <meta property="og:description" content="{{ setting('school.name', 'Koreng Secondary School') }}, {{ setting('school.district', 'Bukedea District') }}, Uganda. {{ setting('brand.tagline', 'Unity Fosters Change') }}.">
        <meta property="og:image" content="{{ asset('brand/koreng-crest-1600.png') }}">
        <link rel="canonical" href="{{ url()->current() }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('brand/koreng-mark.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon-180.png') }}">
        <link rel="preload" href="{{ asset('fonts/source-sans-3-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/poppins-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/poppins-latin-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/poppins-latin-800-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/source-serif-4-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/source-serif-4-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <title>@yield('title', config('app.name'))</title>
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        <link rel="stylesheet" href="{{ route('theme.css') }}">
    </head>
    <body>
        <a class="skip-link" href="#main-content">Skip to main content</a>
        @yield('header')
        <main id="main-content">
            @yield('content')
        </main>
        @yield('footer')
    </body>
</html>
