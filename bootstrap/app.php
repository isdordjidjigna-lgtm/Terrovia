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
        // Alias des middlewares S1/S2.
        $middleware->alias([
            'role' => \App\Http\Middleware\VerifierRole::class,
            'role.web' => \App\Http\Middleware\RestreindreRoleWeb::class,
            'compte.actif' => \App\Http\Middleware\VerifierCompteActif::class,
        ]);

        // Les invités sont renvoyés vers la page de connexion du front.
        $middleware->redirectGuestsTo('/connexion');

        // Routes /api stateful : le front Blade same-origin est authentifié
        // par cookie de session (Sanctum stateful + CSRF). Les requêtes avec
        // jeton Bearer (Postman, tests) ne passent pas par ce middleware.
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            'throttle:api',
        ]);

        // Toutes les routes /api/* répondent en JSON, même sans en-tête Accept.
        $middleware->api(append: [\App\Http\Middleware\ForcerJsonApi::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
