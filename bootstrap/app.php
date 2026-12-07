<?php

use App\Http\Middleware\ConEspacio;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
        $middleware->alias([
            'espacio' => ConEspacio::class,
        ]);
        // El espacio tiene que estar en Context antes de resolver los modelos de la ruta.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ConEspacio::class,
        );
        $middleware->validateCsrfTokens(except: ['webhook/*']);
        // Railway termina TLS en su proxy; sin esto las URLs y los assets salen en http.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
