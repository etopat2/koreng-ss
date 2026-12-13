<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#23405F">
        <meta name="description" content="@yield('description', setting('school.name', 'Koreng Secondary School').', '.setting('school.district', 'Bukedea District').', Uganda. '.setting('brand.tagline', 'Unity Fosters Change').'.')">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ trim($__env->yieldContent('title', config('app.name'))) }}">
        <meta property="og:description" content="@yield('description', setting('school.name', 'Koreng Secondary School').', '.setting('school.district', 'Bukedea District').', Uganda. '.setting('brand.tagline', 'Unity Fosters Change').'.')">
        <meta property="og:image" content="{{ asset('brand/koreng-crest-1600.png') }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta name="twitter:card" content="summary_large_image">
        <link rel="canonical" href="{{ url()->current() }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('brand/koreng-mark.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('brand/apple-touch-icon-180.png') }}">
        <link rel="preload" href="{{ asset('fonts/source-sans-3-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/poppins-latin-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <title>@yield('title', config('app.name'))</title>
        <script>
            (() => {
                let preference = 'auto'
                try { const saved = localStorage.getItem('kss.theme.preference'); if (['auto', 'light', 'dark', 'high-contrast'].includes(saved)) preference = saved } catch {}
                const dark = preference === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches
                document.documentElement.dataset.theme = preference === 'auto' ? (dark ? 'dark' : 'light') : preference
            })()
        </script>
        <style>body{margin:0;background:var(--surface-0);color:var(--text-primary);font-family:'Source Sans 3',system-ui,sans-serif;line-height:1.5}img{max-width:100%}.site-header{position:relative;z-index:2}</style>
        @vite(['resources/css/app.css'])
        <link rel="stylesheet" href="{{ route('theme.css') }}">
    </head>
    <body>
        <a class="skip-link" href="#main-content">{{ __('public.skip') }}</a>
        @hasSection('header')
            @yield('header')
        @else
            <header class="site-header">
                <a href="/" aria-label="{{ setting('school.name', 'Koreng Secondary School') }} home"><x-brand-logo variant="horizontal" :alt="setting('school.name', 'Koreng Secondary School')" class="site-logo" /></a>
                <nav aria-label="Main navigation" class="site-nav">
                    <a href="/about">{{ __('public.nav.about') }}</a><a href="/academics">{{ __('public.nav.academics') }}</a><a href="/admissions">{{ __('public.nav.admissions') }}</a><a href="/news">{{ __('public.nav.news') }}</a><a href="/vacancies">{{ __('public.nav.vacancies') }}</a><a href="/results">{{ __('public.nav.results') }}</a><a href="/contact">{{ __('public.nav.contact') }}</a>
                    <a class="primary-link nav-apply" href="/admissions">{{ __('public.nav.apply') }}</a>
                    <a class="staff-login-link" href="{{ url('/portal/login') }}">Staff sign in</a>
                </nav>
            </header>
        @endif
        <main id="main-content">
            @yield('content')
        </main>
        @hasSection('footer')
            @yield('footer')
        @else
            <footer class="site-footer public-footer">
                <x-brand-logo variant="mark" class="footer-mark" />
                <div><strong>{{ setting('school.name', 'Koreng Secondary School') }}</strong><br>{{ setting('school.address', 'Koreng Village, Koreng Parish, Kangole Sub-county, Bukedea District, Uganda') }}</div>
                <a href="https://maps.google.com/?q={{ urlencode(setting('school.address', 'Koreng Village, Bukedea District, Uganda')) }}">Find us on the map</a>
                <a href="/privacy">Privacy and cookies</a>
                <a href="{{ url('/portal/login') }}">Staff sign in</a>
                <small>Powered by KSS-MIS</small>
            </footer>
        @endif
        <aside id="cookie-notice" class="cookie-notice" aria-label="Cookie notice" hidden>
            <p>{{ __('public.cookie.notice') }} <a href="/privacy">{{ __('public.cookie.privacy') }}</a>.</p>
            <button type="button" id="cookie-notice-close">{{ __('public.cookie.close') }}</button>
        </aside>
        <script>
            (() => {
                const notice = document.getElementById('cookie-notice')
                const close = document.getElementById('cookie-notice-close')
                if (!notice || !close) return
                try { if (localStorage.getItem('kss-cookie-notice') !== 'closed') notice.hidden = false } catch {}
                close.addEventListener('click', () => { notice.hidden = true; try { localStorage.setItem('kss-cookie-notice', 'closed') } catch {} })
            })()
        </script>
    </body>
</html>
