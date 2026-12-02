<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Kiadáskövető — személyes pénzügyi nyilvántartó, havi költségkeret-figyelő és automatizált ismétlődő tétel-kezelő.">

        <title inertia>{{ config('app.name', 'Kiadáskövető') }}</title>
        <link rel="icon" href="/favicon.ico">

        <script>
            (function () {
                try {
                    var pref = localStorage.getItem('kiadas-theme');
                    var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                    var isDark = pref === 'dark' || (pref !== 'light' && prefersDark);
                    document.documentElement.classList.toggle('dark', isDark);
                    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
                } catch (e) {}
            })();
        </script>

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @inertiaHead
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
        @inertia
    </body>
</html>
