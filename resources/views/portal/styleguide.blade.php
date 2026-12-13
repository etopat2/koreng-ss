<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#23405F">
    <title>KSS component style guide</title>
    <script>
        (() => {
            let preference = 'auto'
            try { const saved = localStorage.getItem('kss.theme.preference'); if (['auto', 'light', 'dark', 'high-contrast'].includes(saved)) preference = saved } catch {}
            const dark = preference === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches
            document.documentElement.dataset.theme = preference === 'auto' ? (dark ? 'dark' : 'light') : preference
        })()
    </script>
    @vite(['resources/css/app.css', 'resources/js/styleguide.ts'])
    <link rel="stylesheet" href="{{ route('theme.css') }}">
</head>
<body class="kss-styleguide-body">
    <div id="styleguide-app"></div>
</body>
</html>
