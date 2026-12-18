<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#11110F">
    <x-theme-initializer />
    <title>@yield('title', config('app.name', 'WAKS SOLAR'))</title>
    <meta name="description" content="@yield('description', 'A dedicated shareholder management platform for WAKS SOLAR departments.')">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600|manrope:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-site">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:px-4 focus:py-3">Skip to main content</a>
    <div class="site-shell">
        <x-site-navigation />
        <main id="main-content">@yield('content')</main>
        <x-site-footer />
    </div>
</body>
</html>
