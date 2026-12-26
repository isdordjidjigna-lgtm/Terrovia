<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConnexionRequest;
use App\Http\Requests\InscriptionRequest;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Authentification par jetons Laravel Sanctum.
 */
class AuthController extends Controller
{
    /**
     * POST /api/inscription — crée un compte producteur ou acheteur.
     */
    public function inscription(InscriptionRequest $request): JsonResponse
    {
        $donnees = $request->validated();

        $utilisateur = Utilisateur::create([
            'nom' => $donnees['nom'],
            'telephone' => $donnees['telephone'] ?? null,
            'email' => $donnees['email'] ?? null,
            'mot_de_passe' => $donnees['mot_de_passe'],
            'role' => $donnees['role'],
            'type_acheteur' => $donnees['type_acheteur'] ?? null,
            'ville' => $donnees['ville'],
            'region' => $donnees['region'],
            'adresse' => $donnees['adresse'] ?? null,
            'statut' => 'actif',
        ]);

        // Un producteur possède obligatoirement une ligne profil_producteur.
        // La localisation du profil reprend ville/région du compte.
        if ($utilisateur->role === 'producteur') {
            $utilisateur->profilProducteur()->create([
                'localite' => $utilisateur->ville,
                'region' => $utilisateur->region,
            ]);
        }

        $jeton = $utilisateur->createToken('api')->plainTextToken;

        return response()->json([
            'message' => 'Compte créé avec succès.',
            'utilisateur' => $utilisateur->loadMissing('profilProducteur'),
            'token' => $jeton,
        ], 201);
    }

    /**
     * POST /api/connexion — identifiant (téléphone ou e-mail) + mot de passe.
     */
    public function connexion(ConnexionRequest $request): JsonResponse
    {
        $donnees = $request->validated();
        $identifiant = $donnees['identifiant'];

        // Recherche par téléphone OU par e-mail.
        $utilisateur = Utilisateur::where('telephone', $identifiant)
            ->orWhere('email', $identifiant)
            ->first();

        if (! $utilisateur || ! Hash::check($donnees['mot_de_passe'], $utilisateur->mot_de_passe)) {
            // 401 volontairement générique : on ne précise pas si le compte
            // ou le mot de passe est en cause.
            return response()->json([
                'message' => 'Identifiants incorrects.',
            ], 401);
        }

        if ($utilisateur->statut === 'suspendu') {
            return response()->json([
                'message' => 'Ce compte est suspendu. Contactez un administrateur pour plus d’informations.',
            ], 403);
        }

        $jeton = $utilisateur->createToken('api')->plainTextToken;

        return response()->json([
            'message' => 'Connexion réussie.',
            'utilisateur' => $utilisateur->loadMissing('profilProducteur'),
            'token' => $jeton,
        ]);
    }

    /**
     * POST /api/deconnexion — révoque le jeton courant.
     */
    public function deconnexion(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }
}
