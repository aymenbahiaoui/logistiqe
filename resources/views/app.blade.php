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

        {{-- Pre-paint: apply the saved theme (dark by default) and the saved
             language direction before first paint, so the page never flashes
             light or renders left-to-right before switching to Arabic. Keys
             and defaults come from resources/js/theme/ui-prefs.json, the same
             file ThemeContext.jsx and LanguageContext.jsx import. Fonts are
             self-hosted through Vite (resources/js/index.css). --}}
        @php($uiPrefs = json_decode(file_get_contents(resource_path('js/theme/ui-prefs.json')), true))
        {{-- Fonts are preloaded so they are ready at first paint: a late
             swap would reflow text and register as layout shift. Arabic
             weights are only requested when the page is in Arabic. --}}
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset('node_modules/@fontsource-variable/inter/files/inter-latin-wght-normal.woff2') }}">
        @php($arabicFonts = collect([400, 500, 600])->map(fn ($w) => Vite::asset("node_modules/@fontsource/ibm-plex-sans-arabic/files/ibm-plex-sans-arabic-arabic-{$w}-normal.woff2"))->all())
        <script>
            (function () {
                var p = @json($uiPrefs), arabicFonts = @json($arabicFonts), root = document.documentElement, theme = p.defaultTheme, lang = p.defaultLang;
                try {
                    var t = localStorage.getItem(p.themeKey);
                    if (t === 'light' || t === 'dark') theme = t;
                    var l = localStorage.getItem(p.langKey);
                    if (p.languages.indexOf(l) > -1) lang = l;
                } catch (e) {}
                root.classList.toggle('dark', theme === 'dark');
                root.lang = lang;
                root.dir = p.rtlLanguages.indexOf(lang) > -1 ? 'rtl' : 'ltr';
                if (lang === 'ar') {
                    arabicFonts.forEach(function (href) {
                        var link = document.createElement('link');
                        link.rel = 'preload'; link.as = 'font'; link.type = 'font/woff2'; link.crossOrigin = ''; link.href = href;
                        document.head.appendChild(link);
                    });
                }
            })();
        </script>

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
