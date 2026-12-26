<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfilRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Profil de l'utilisateur connecté (GET/PUT /api/moi).
 */
class ProfilController extends Controller
{
    /**
     * GET /api/moi — profil complet de l'utilisateur connecté.
     */
    public function moi(Request $request): JsonResponse
    {
        return response()->json([
            'utilisateur' => $request->user()->loadMissing('profilProducteur'),
        ]);
    }

    /**
     * PUT /api/moi — met à jour le profil.
     * Le rôle et le statut ne peuvent jamais être modifiés ici.
     */
    public function mettreAJour(UpdateProfilRequest $request): JsonResponse
    {
        $utilisateur = $request->user();
        $donnees = $request->validated();

        // Mise à jour des champs du compte (hors role/statut, non validés).
        $utilisateur->fill(collect($donnees)->except('profil')->all())->save();

        // Champs du profil producteur, uniquement pour un producteur.
        if ($utilisateur->role === 'producteur' && isset($donnees['profil'])) {
            $profil = $utilisateur->profilProducteur;

            if ($profil) {
                $profil->fill($donnees['profil'])->save();
            } else {
                // Sécurité : un producteur sans profil en reçoit un.
                $utilisateur->profilProducteur()->create([
                    'localite' => $donnees['profil']['localite'] ?? $utilisateur->ville,
                    'region' => $donnees['profil']['region'] ?? $utilisateur->region,
                    'description' => $donnees['profil']['description'] ?? null,
                    'types_produits' => $donnees['profil']['types_produits'] ?? null,
                ]);
            }
        }

        return response()->json([
            'message' => 'Profil mis à jour.',
            'utilisateur' => $utilisateur->fresh()->loadMissing('profilProducteur'),
        ]);
    }
}
