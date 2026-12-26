<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse (403 JSON) toute requête authentifiée émise par un compte suspendu,
 * même si son jeton Sanctum est encore valide (filet de sécurité en plus
 * de la révocation des jetons à la suspension).
 */
class VerifierCompteActif
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->statut === 'suspendu') {
            return response()->json([
                'message' => 'Ce compte est suspendu. Contactez un administrateur pour plus d’informations.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
