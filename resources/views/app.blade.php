<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script nonce="{{ request()->attributes->get('csp-nonce') }}">
            (function() {
                // A stored client preference wins over the server default, avoiding a theme flash.
                let stored = null;
                try { stored = localStorage.getItem('appearance'); } catch (e) {}
                const appearance = stored || '{{ $appearance ?? "dark" }}';

                document.documentElement.classList.toggle('dark', appearance === 'dark');

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #efe6d3;
            }

            html.dark {
                background-color: #16120e;
            }
        </style>

        {{-- Deliberately no static title element: with SSR it renders beside the page's own and crawlers may pick the generic one. Inertia's Head component supplies it server- and client-side. --}}

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <link rel="preload" href="/font/web/instrument-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/font/web/cormorant-garamond-latin-500-normal.woff2" as="font" type="font/woff2" crossorigin>

        <meta name="theme-color" content="#16120e">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:locale" content="en_US">

        <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} — Changelog" href="{{ route('changelog.feed') }}">

        @routes(auth()->check() ? null : 'public', request()->attributes->get('csp-nonce'))
        @vite(['resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
