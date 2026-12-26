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

        $reponse = $next($request);

        // En-têtes de sécurité sur toutes les réponses API (S6).
        $reponse->headers->set('X-Content-Type-Options', 'nosniff');
        $reponse->headers->set('X-Frame-Options', 'DENY');
        $reponse->headers->set('Referrer-Policy', 'no-referrer');
        // HSTS uniquement derrière HTTPS.
        if ($request->secure()) {
            $reponse->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        // Les réponses authentifiées ne doivent pas être mises en cache.
        if ($request->user()) {
            $reponse->headers->set('Cache-Control', 'no-store');
        }

        return $reponse;
    }
}
