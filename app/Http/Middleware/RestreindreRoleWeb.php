<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restreint une page web à un rôle (abort 403 → page d'erreur du site).
 * Usage : ->middleware('role.web:acheteur')
 */
class RestreindreRoleWeb
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $utilisateur = $request->user();

        if (! $utilisateur || $utilisateur->role !== $role) {
            abort(403);
        }

        return $next($request);
    }
}
