<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token CSRF / sesi kedaluwarsa (419): jangan tampilkan "Page Expired", arahkan ulang dengan token baru.
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            if ($request->is('login')) {
                return redirect()->route('login')
                    ->withInput($request->except('password', '_token'))
                    ->with('status', 'Halaman sempat kedaluwarsa. Silakan masuk lagi.');
            }

            return redirect()->back()
                ->withInput($request->except('password', 'password_confirmation', '_token'))
                ->with('warning', 'Halaman sempat kedaluwarsa. Silakan coba lagi.');
        });
    })->create();
