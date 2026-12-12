<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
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
            window.kssBrand = {
                logos: @json([
                    'crest' => app(\App\Support\Settings\SettingStore::class)->get('brand.logo.crest', asset('brand/koreng-crest.svg')),
                    'horizontal' => app(\App\Support\Settings\SettingStore::class)->get('brand.logo.horizontal', asset('brand/koreng-logo-horizontal.svg')),
                    'mark' => app(\App\Support\Settings\SettingStore::class)->get('brand.logo.mark', asset('brand/koreng-mark.svg')),
                ]),
            };
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
        <link rel="stylesheet" href="{{ route('theme.css') }}">
    </head>
    <body>
        <div id="portal-app"></div>
    </body>
</html>
