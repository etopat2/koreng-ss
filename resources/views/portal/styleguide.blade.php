<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#23405F">
    <title>KSS component style guide</title>
    @vite(['resources/css/app.css', 'resources/js/styleguide.ts'])
    <link rel="stylesheet" href="{{ route('theme.css') }}">
</head>
<body class="kss-styleguide-body">
    <div id="styleguide-app"></div>
</body>
</html>
