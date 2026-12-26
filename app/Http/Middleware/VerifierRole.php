<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restreint une route à un rôle utilisateur (producteur, acheteur, admin).
 *
 * Usage : ->middleware('role:producteur')
 * Réponse 403 JSON homogène en cas d'interdiction.
 */
class VerifierRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $utilisateur = $request->user();

        if (! $utilisateur || $utilisateur->role !== $role) {
            return response()->json([
                'message' => 'Accès interdit : rôle « '.$role.' » requis.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
