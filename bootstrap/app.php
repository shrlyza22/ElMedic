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
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
        // Dipasang paling depan supaya pesan error 419/403 ikut bahasa pilihan
        $middleware->encryptCookies(except: ['bahasa']);
        $middleware->web(prepend: [\App\Http\Middleware\SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Token CSRF basi (halaman dibuka terlalu lama / sesi sudah berganti):
        // kembalikan ke halaman sebelumnya dengan pesan, bukan halaman "419 Page Expired".
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            $target = auth()->check() ? back() : redirect()->route('login');

            return $target
                ->withInput($request->except('password', '_token'))
                ->withErrors(['session' => __('Sesi halaman sudah kedaluwarsa. Silakan coba lagi.')]);
        });
    })->create();
