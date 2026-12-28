<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\InscriptionRequest;
use App\Models\Utilisateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Authentification du front par session Laravel (garde « web »).
 * Le cookie de session est httpOnly + SameSite=Lax ; le CSRF est géré
 * par le middleware web standard. Aucun jeton n'est stocké côté client.
 */
class AuthController extends Controller
{
    /** POST /connexion — identifiant (téléphone ou e-mail) + mot de passe. */
    public function connexion(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'identifiant' => ['required', 'string', 'max:150'],
            'mot_de_passe' => ['required', 'string'],
        ]);

        $utilisateur = Utilisateur::where('telephone', $donnees['identifiant'])
            ->orWhere('email', $donnees['identifiant'])
            ->first();

        // Message volontairement générique : on ne dit jamais si c'est
        // l'identifiant ou le mot de passe qui est faux (maquette 36/37).
        if (! $utilisateur || ! Hash::check($donnees['mot_de_passe'], $utilisateur->mot_de_passe)) {
            throw ValidationException::withMessages([
                'identifiant' => 'Identifiants incorrects.',
            ]);
        }

        if ($utilisateur->statut === 'suspendu') {
            throw ValidationException::withMessages([
                'identifiant' => 'Ce compte est suspendu. Contactez un administrateur.',
            ]);
        }

        Auth::login($utilisateur);
        $request->session()->regenerate();

        return redirect()->intended(route('profil'));
    }

    /** POST /inscription — mêmes règles que POST /api/inscription. */
    public function inscription(InscriptionRequest $request): RedirectResponse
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

        if ($utilisateur->role === 'producteur') {
            $utilisateur->profilProducteur()->create([
                'localite' => $utilisateur->ville,
                'region' => $utilisateur->region,
            ]);
        }

        Auth::login($utilisateur);
        $request->session()->regenerate();

        return redirect()->route('profil');
    }

    /** POST /deconnexion — invalide la session. */
    public function deconnexion(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('accueil');
    }
}
