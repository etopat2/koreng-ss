<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    @php
        $configuredDomain = trim((string) setting('school.website_domain', ''));
        $canonicalBase = $configuredDomain !== '' ? (str_starts_with($configuredDomain, 'http') ? rtrim($configuredDomain, '/') : 'https://'.$configuredDomain) : rtrim(config('app.url'), '/');
        $canonicalUrl = $canonicalBase.parse_url(url()->current(), PHP_URL_PATH);
    @endphp
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#23405F">
        <meta name="description" content="@yield('description', setting('school.name', 'Koreng Secondary School').', '.setting('school.district', 'Bukedea District').', Uganda. '.setting('brand.tagline', 'Unity Fosters Change').'.')">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ trim($__env->yieldContent('title', config('app.name'))) }}">
        <meta property="og:description" content="@yield('description', setting('school.name', 'Koreng Secondary School').', '.setting('school.district', 'Bukedea District').', Uganda. '.setting('brand.tagline', 'Unity Fosters Change').'.')">
        <meta property="og:image" content="{{ asset('brand/koreng-crest-1600.png') }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta name="twitter:card" content="summary_large_image">
        <link rel="canonical" href="{{ $canonicalUrl }}">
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
    <body class="{{ request()->routeIs('public.admissions.apply', 'public.admissions.track') ? 'admissions-public-page' : (request()->routeIs('public.contact', 'public.support.koreng') ? '' : 'has-mobile-apply') }}">
        <a class="skip-link" href="#main-content">{{ __('public.skip') }}</a>
        @hasSection('header')
            @yield('header')
        @else
            <header class="site-header">
                <span class="scroll-progress" aria-hidden="true"></span>
                <a href="/" aria-label="{{ setting('school.name', 'Koreng Secondary School') }} home"><x-brand-logo variant="horizontal" :alt="setting('school.name', 'Koreng Secondary School')" class="site-logo" /></a>
                <nav aria-label="Main navigation" class="site-nav">
                    <a href="/about">{{ __('public.nav.about') }}</a><a href="/academics">{{ __('public.nav.academics') }}</a><a href="/admissions">{{ __('public.nav.admissions') }}</a><a href="/news">{{ __('public.nav.news') }}</a><a href="/vacancies">{{ __('public.nav.vacancies') }}</a><a href="/results">{{ __('public.nav.results') }}</a><a href="/contact">{{ __('public.nav.contact') }}</a>
                    <a class="primary-link nav-apply" href="/admissions">{{ __('public.nav.apply') }}</a>
                    <a class="staff-login-link" href="{{ url('/portal/login') }}">Staff sign in</a>
                    <button type="button" class="public-theme-toggle" aria-label="Switch colour theme" title="Switch colour theme">◐</button>
                </nav>
            </header>
        @endif
        <main id="main-content">
            @yield('content')
        </main>
        <nav class="mobile-apply-bar" aria-label="Quick action"><a href="/admissions">Apply now</a></nav>
        @hasSection('footer')
            @yield('footer')
        @else
            <footer class="site-footer public-footer">
                <x-brand-logo variant="mark" class="footer-mark" />
                <div><strong>{{ setting('school.name', 'Koreng Secondary School') }}</strong><br>{{ setting('school.address', 'Koreng Village, Koreng Parish, Kangole Sub-county, Bukedea District, Uganda') }}</div>
                <a href="https://maps.google.com/?q={{ urlencode(setting('school.address', 'Koreng Village, Bukedea District, Uganda')) }}">Find us on the map</a>
                <a href="/privacy">Privacy and cookies</a>
                <a href="{{ url('/portal/login') }}">Staff sign in</a>
                <form class="newsletter-form" method="post" action="{{ route('public.newsletter.subscribe') }}">@csrf<label for="newsletter-email">School news by email</label><div><input id="newsletter-email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required><button type="submit">Sign me up</button></div><div class="honeypot" aria-hidden="true"><label>Leave this field empty<input name="website" tabindex="-1" autocomplete="off"></label></div>@if (session('newsletter_status'))<small role="status">{{ session('newsletter_status') }}</small>@endif</form>
                <small>Powered by KSS-MIS</small>
            </footer>
        @endif
        <aside id="cookie-notice" class="cookie-notice" aria-label="Cookie choices" hidden>
            <p>{{ setting('privacy.cookie_notice', __('public.cookie.notice')) }} <a href="/privacy">{{ __('public.cookie.privacy') }}</a>.</p>
            <button type="button" data-consent="essential">Essential only</button>
            <button type="button" class="secondary" data-consent="all">Accept all</button>
        </aside>
        <script>
            (() => {
                const notice = document.getElementById('cookie-notice')
                if (notice) {
                    try { if (!localStorage.getItem('kss-cookie-consent')) notice.hidden = false } catch {}
                    notice.querySelectorAll('[data-consent]').forEach(button => button.addEventListener('click', async () => {
                        const choice = button.dataset.consent
                        notice.hidden = true
                        try { localStorage.setItem('kss-cookie-consent', choice) } catch {}
                        try { await fetch('/privacy/consent', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }, body: JSON.stringify({ choice }) }) } catch {}
                    }))
                }
                const header = document.querySelector('.site-header')
                const progress = document.querySelector('.scroll-progress')
                const updateScroll = () => {
                    const total = document.documentElement.scrollHeight - window.innerHeight
                    if (header) header.classList.toggle('is-condensed', window.scrollY > 18)
                    if (progress) progress.style.transform = `scaleX(${total > 0 ? window.scrollY / total : 0})`
                }
                window.addEventListener('scroll', updateScroll, { passive: true }); updateScroll()
                document.querySelector('.public-theme-toggle')?.addEventListener('click', () => {
                    const root = document.documentElement
                    const next = root.dataset.theme === 'dark' ? 'light' : 'dark'
                    root.dataset.theme = next
                    try { localStorage.setItem('kss.theme.preference', next) } catch {}
                })
            })()
        </script>
    </body>
</html>
