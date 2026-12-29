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
        if ($trustedProxies = env('TRUSTED_PROXIES')) {
            $proxies = $trustedProxies === '*'
                ? '*'
                : array_map('trim', explode(',', (string) $trustedProxies));
            $middleware->trustProxies(at: $proxies);
        }

        $middleware->alias([
            'role'  => \App\Http\Middleware\RoleMiddleware::class,
            'aktif' => \App\Http\Middleware\EnsureUserIsActive::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'midtrans/notification',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
