<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Detrás de un proxy, la IP real hace falta para limitar los intentos de acceso.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies);
        }

        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        $middleware->append(\App\Http\Middleware\CabecerasSeguras::class);

        $middleware->alias([
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
            'activo' => \App\Http\Middleware\EnsureUserIsActive::class,
            'organizador' => \App\Http\Middleware\EnsureUserIsOrganizer::class,
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
        ]);

        
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // La API responde siempre en JSON, aunque el cliente no envíe la cabecera Accept.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
