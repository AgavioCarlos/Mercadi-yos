<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="color-scheme" content="light">
        <meta name="theme-color" content="#f4efe7">
        @php
            $meta = array_merge([
                'title' => config('app.name', 'Mercadiyos'),
                'description' => 'Guía comunitaria de Plan de Arroyos: negocios, agenda, lugares y cultura del pueblo.',
                'image' => url('/portada-facebook.png'),
                'url' => url()->current(),
            ], $meta ?? []);
        @endphp
        <meta name="description" content="{{ $meta['description'] }}">
        {{-- Vista previa al compartir en WhatsApp y Facebook --}}
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Mercadi-yos">
        <meta property="og:locale" content="es_MX">
        <meta property="og:title" content="{{ $meta['title'] }}">
        <meta property="og:description" content="{{ $meta['description'] }}">
        <meta property="og:image" content="{{ $meta['image'] }}">
        <meta property="og:url" content="{{ $meta['url'] }}">
        <meta name="twitter:card" content="summary_large_image">
        <script>
            (() => {
                const updateTheme = () => {
                    const hour = new Date().getHours();
                    const isNight = hour >= 18 || hour < 6;
                    const theme = isNight ? 'dark' : 'light';

                    document.documentElement.dataset.theme = theme;
                    document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', theme);
                    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', isNight ? '#151a17' : '#f4efe7');
                };

                updateTheme();
                window.setInterval(updateTheme, 60_000);
                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'visible') {
                        updateTheme();
                    }
                });
            })();
        </script>

        {{-- Aplicación web instalable (PWA) --}}
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="Mercadiyos">

        <link rel="icon" href="/icons/favicon-32.png" type="image/png" sizes="32x32">
        <link rel="icon" href="/icons/icon-192.png" type="image/png" sizes="192x192">
        <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Mercadiyos') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
