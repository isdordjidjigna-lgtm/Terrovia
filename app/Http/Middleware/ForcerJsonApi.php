<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Force les réponses JSON sur l'API : un client qui oublie l'en-tête
 * Accept: application/json reçoit quand même du JSON (401/403/422)
 * au lieu d'une redirection HTML vers une route "login" inexistante.
 */
class ForcerJsonApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
