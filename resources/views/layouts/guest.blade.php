<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- PWA -->
        <link rel="icon" type="image/x-icon" href="/favicon.ico">
        <link rel="icon" type="image/png" sizes="32x32" href="/icons/favicon-32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/icons/favicon-16.png">
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="theme-color" content="#0b1120">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Absensi">
        <meta name="apple-mobile-web-app-status-bar-style" content="black">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <script>if ('serviceWorker' in navigator) { window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); }); }</script>

        <script>document.documentElement.classList.toggle('dark', (() => { try { return localStorage.getItem('darkMode') !== 'false'; } catch (e) { return true; } })());</script>

        <!-- Fonts: Outfit (design.md) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=outfit:300,400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="glass-app antialiased">
        <div aria-hidden="true" class="ambient-orb-1"></div>
        <div aria-hidden="true" class="ambient-orb-2"></div>

        <div class="relative z-10 min-h-screen flex flex-col justify-center items-center px-4 py-8">
            <a href="/" aria-label="Home">
                <x-application-logo class="w-16 h-16 fill-current text-primary" />
            </a>

            <div class="glass-panel liquid-card w-full sm:max-w-md mt-6 px-6 py-6 rounded-3xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
