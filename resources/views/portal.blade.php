<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
    <meta name="app-version" content="{{ config('app.version', '0.1.0') }}">
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#23405F">
        <link rel="manifest" href="{{ asset('build/manifest.webmanifest') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('brand/koreng-mark.svg') }}" type="image/svg+xml">
        <link rel="icon" href="{{ asset('brand/icon-192.png') }}" sizes="192x192" type="image/png">
        <link rel="icon" href="{{ asset('brand/icon-512.png') }}" sizes="512x512" type="image/png">
        <link rel="icon" href="{{ asset('brand/icon-maskable-512.png') }}" sizes="512x512" type="image/png" data-purpose="maskable">
        <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon-180.png') }}">
        <link rel="preload" href="{{ asset('fonts/source-sans-3-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/poppins-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/poppins-latin-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/poppins-latin-800-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/source-serif-4-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/source-serif-4-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <title>{{ config('app.name') }}</title>
        <script>
            (() => {
                let preference = 'auto'
                try { const saved = localStorage.getItem('kss.theme.preference'); if (['auto', 'light', 'dark', 'high-contrast'].includes(saved)) preference = saved } catch {}
                const dark = preference === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches
                document.documentElement.dataset.theme = preference === 'auto' ? (dark ? 'dark' : 'light') : preference
                document.documentElement.dataset.themePreference = preference
            })()
        </script>
        <script>
            window.kssBrand = {
            logos: {
                crest: @json(asset('brand/koreng-crest.svg')),
                horizontal: @json(asset('brand/koreng-logo-horizontal.svg')),
                mark: @json(asset('brand/koreng-mark.svg')),
            },
            };
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        <link rel="stylesheet" href="{{ route('theme.css') }}">
    </head>
    <body>
        <div id="portal-app"></div>
    </body>
</html>
