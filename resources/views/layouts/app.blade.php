<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ darkMode: (() => { try { return localStorage.getItem('darkMode') !== 'false'; } catch (e) { return true; } })(), sideOpen: false }" x-init="$watch('darkMode', val => (() => { try { localStorage.setItem('darkMode', val); } catch (e) {} })())" :class="{ 'dark': darkMode }" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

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

    <!-- Tema: dark default; cegah flash sebelum Alpine siap -->
    <script>document.documentElement.classList.toggle('dark', (() => { try { return localStorage.getItem('darkMode') !== 'false'; } catch (e) { return true; } })());</script>

    <!-- Fonts: Outfit (design.md) -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=outfit:300,400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="glass-app antialiased selection:bg-primary/20">
    <div aria-hidden="true" class="ambient-orb-1"></div>
    <div aria-hidden="true" class="ambient-orb-2"></div>

    @php
        $menu = auth()->user()->isAdmin() ? 'layouts.sidebar.admin'
            : (auth()->user()->isAtasan() ? 'layouts.sidebar.atasan' : 'layouts.sidebar.karyawan');
    @endphp

    <div class="relative z-10 flex min-h-screen">
        <!-- Sidebar desktop: glass dengan notch melengkung -->
        <aside id="main-sidebar" data-purpose="sidebar"
               class="glass-sidebar hidden md:flex fixed left-4 top-1/2 -translate-y-1/2 z-20 w-[72px] flex-col px-3 overflow-visible"
               style="padding-top: 46px; padding-bottom: 46px;">
            <div aria-hidden="true" class="glass-sidebar-bg absolute inset-0 pointer-events-none overflow-hidden" style="clip-path: url(#sidebar-notch-clip);"></div>
            <svg aria-hidden="true" class="absolute inset-0 w-full h-full pointer-events-none z-10 overflow-visible">
                <path id="sidebar-border-path" fill="none" stroke-width="1.25"></path>
            </svg>
            <svg aria-hidden="true" class="absolute pointer-events-none" width="0" height="0">
                <defs>
                    <clipPath id="sidebar-notch-clip" clipPathUnits="userSpaceOnUse">
                        <path id="sidebar-clip-path"></path>
                    </clipPath>
                </defs>
            </svg>
            <div class="relative z-20">
                <nav id="sidebar-nav" aria-label="Main Navigation" class="space-y-1.5">
                    @include($menu)
                </nav>
            </div>
        </aside>

        <!-- Sidebar mobile: drawer -->
        <div x-show="sideOpen" x-cloak class="md:hidden fixed inset-0 z-40" @keydown.escape.window="sideOpen = false">
            <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="sideOpen = false"></div>
            <aside class="glass-drawer glass-panel absolute left-3 top-3 bottom-3 w-64 rounded-3xl p-4 overflow-y-auto"
                   x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-4 opacity-0" x-transition:enter-end="translate-x-0 opacity-100">
                <nav aria-label="Mobile Navigation" class="space-y-1">
                    @include($menu)
                </nav>
            </aside>
        </div>

        <!-- Konten -->
        <div class="flex-1 flex flex-col min-w-0 md:pl-[172px]">
            <header class="relative z-30 h-16 px-4 md:px-8 grid grid-cols-3 items-center">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sideOpen = true" aria-label="Buka menu"
                            class="md:hidden glass-panel liquid-card w-10 h-10 rounded-full flex items-center justify-center text-slate-700 dark:text-slate-200">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/></svg>
                    </button>
                </div>

                <h2 class="text-lg font-medium tracking-tight text-center truncate text-slate-800 dark:text-white">{{ $header ?? '' }}</h2>

                <div class="flex items-center justify-end">
                    <div x-data="{ open: false }" class="relative">
                        <div class="glass-panel liquid-card rounded-full p-1 flex items-center gap-2">
                            <button type="button" @click="darkMode = !darkMode" aria-label="Ganti tema"
                                    class="glass-panel w-9 h-9 rounded-full flex items-center justify-center hover:text-primary transition">
                                <svg x-show="darkMode" class="w-5 h-5 text-amber-300" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                                <svg x-show="!darkMode" x-cloak class="w-5 h-5 text-slate-700" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                            </button>
                            <button type="button" @click="open = !open" aria-label="Menu user" aria-haspopup="true" :aria-expanded="open"
                                    class="w-9 h-9 rounded-full liquid-avatar text-white flex items-center justify-center text-sm font-medium">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </button>
                        </div>

                        <div x-show="open" x-cloak @click.away="open = false" x-transition
                             class="glass-panel absolute right-0 mt-3 w-56 rounded-2xl py-2 z-50">
                            <div class="px-4 py-2 border-b border-slate-300/40 dark:border-white/10">
                                <p class="text-sm font-medium truncate">{{ auth()->user()->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ auth()->user()->email }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm hover:bg-primary/10">Profil</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm hover:bg-primary/10">Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-8 max-w-[1600px] w-full mx-auto">
                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- SweetAlert Flash Messages -->
    <script>
        // Tampilkan SweetAlert untuk pesan flash
        @if (session('success'))
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: '{{ session('success') }}',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                toast: true,
                position: 'top-end',
                customClass: { popup: 'glass-swal' }
            });
        @endif

        @if (session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: '{{ session('error') }}',
                showConfirmButton: true,
                confirmButtonColor: '#EF4444',
                @if (session('error_action'))
                showCancelButton: true,
                confirmButtonText: @json(session('error_action.label')),
                cancelButtonText: 'Tutup',
                cancelButtonColor: '#64748b',
                @endif
                customClass: { popup: 'glass-swal' }
            })@if (session('error_action')).then((r) => { if (r.isConfirmed) { window.location.href = @json(session('error_action.url')); } })@endif;
        @endif

        @if (session('warning'))
            Swal.fire({
                icon: 'warning',
                title: 'Peringatan!',
                text: '{{ session('warning') }}',
                showConfirmButton: true,
                confirmButtonColor: '#F59E0B',
                customClass: { popup: 'glass-swal' }
            });
        @endif

        @if (session('info'))
            Swal.fire({
                icon: 'info',
                title: 'Informasi',
                text: '{{ session('info') }}',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                toast: true,
                position: 'top-end',
                customClass: { popup: 'glass-swal' }
            });
        @endif

        // Fungsi global konfirmasi hapus
        function confirmDelete(formId, title = 'Yakin?', text = 'Tindakan ini tidak bisa dibatalkan!') {
            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal',
                customClass: { popup: 'glass-swal' }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById(formId).submit();
                }
            });
        }
    </script>
</body>
</html>
