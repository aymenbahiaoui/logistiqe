<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        {{-- Favicon — this tag is only the pre-hydration default (logolight.png
             is the navy mark, logodark.png the white one; both transparent
             PNGs). The live swap is driven by the BROWSER's colour scheme in
             resources/js/theme/ThemeContext.jsx, which replaces this element
             on mount and whenever that scheme changes — dark browser gets the
             white mark, light browser the navy one, independently of the
             app's own light/dark toggle.

             Do NOT try to do it declaratively with
             `media="(prefers-color-scheme: dark)"` on two icon links: Chrome
             and Edge ignore `media` on <link rel="icon"> entirely, so the icon
             simply never changes there (only Safari honours it).

             apple-touch-icon stays on the navy mark on purpose — an iOS home
             screen renders it on a light tile. --}}
        <link rel="icon" type="image/png" href="/images/logolight.png">
        <link rel="apple-touch-icon" href="/images/logolight.png">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased" style="background-color: #050b16;">
        @inertia
    </body>
</html>
