<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Absensi') }}</title>

        <!-- Fonts: Outfit (design.md) -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=outfit:300,400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="login-app flex items-center justify-center p-6 antialiased selection:bg-indigo-500/30 selection:text-white">
        <main class="w-full max-w-[440px]">
            <section class="login-card rounded-3xl p-8 sm:p-10" aria-labelledby="login-heading">
                <div aria-hidden="true" class="login-card-glow"></div>

                <header class="relative z-10 mb-8 text-center">
                    <h1 id="login-heading" class="login-heading text-2xl sm:text-[26px] font-semibold tracking-tight">Masuk</h1>
                </header>

                <x-auth-session-status class="relative z-10 mb-4" :status="session('status')" />

                <form method="POST" action="{{ route('login') }}" class="relative z-10 space-y-5">
                    @csrf

                    <!-- Username -->
                    <div>
                        <label for="username" class="login-label">Username</label>
                        <input id="username" class="login-input" type="text" name="username" value="{{ old('username') }}" placeholder="username" required autofocus autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false">
                        <x-input-error :messages="$errors->get('username')" class="mt-2" />
                    </div>

                    <!-- Password -->
                    <div x-data="{ show: false }">
                        <label for="password" class="login-label">Kata Sandi</label>
                        <div class="relative">
                            <input id="password" class="login-input pr-11" :type="show ? 'text' : 'password'" type="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                            <button type="button" @click="show = !show" :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" aria-label="Tampilkan kata sandi"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-white transition-colors focus:outline-none">
                                <svg x-show="!show" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" stroke-linecap="round" stroke-linejoin="round"></path>
                                    <path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" stroke-linecap="round" stroke-linejoin="round"></path>
                                </svg>
                                <svg x-show="show" x-cloak style="display:none" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" stroke-linecap="round" stroke-linejoin="round"></path>
                                </svg>
                            </button>
                        </div>
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <!-- Remember Me & Forgot Password -->
                    <div class="flex items-center justify-between pt-1">
                        <label for="remember_me" class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input id="remember_me" type="checkbox" name="remember" value="1" checked class="h-4 w-4 rounded border-slate-600/70 bg-[#0d102b]/80 text-indigo-500 focus:ring-indigo-500/40 focus:ring-offset-0">
                            <span class="text-sm text-slate-300">{{ __('Remember me') }}</span>
                        </label>

                        @if (Route::has('password.request'))
                            <a class="text-sm font-medium text-indigo-300/90 hover:text-white transition-colors" href="{{ route('password.request') }}">
                                {{ __('Forgot your password?') }}
                            </a>
                        @endif
                    </div>

                    <div class="pt-3">
                        <button type="submit" class="login-btn">{{ __('Log in') }}</button>
                    </div>
                </form>
            </section>
        </main>
            <script>
            // Safari/iPad bisa memulihkan halaman login lama dari cache (token CSRF basi): muat ulang supaya token baru.
            window.addEventListener('pageshow', function (e) { if (e.persisted) { window.location.reload(); } });
        </script>
    </body>
</html>
