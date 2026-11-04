<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title inertia>{{ config('docora.site.name') }}</title>
    <link rel="icon" href="/favicon.ico">
    @viteReactRefresh
    @vite(['src/css/app.css', 'src/app.tsx'])
    @inertiaHead
</head>
<body class="min-h-full">
    @inertia
</body>
</html>
