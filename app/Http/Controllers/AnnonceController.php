<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnnonceRequest;
use App\Http\Requests\UpdateAnnonceRequest;
use App\Http\Requests\UpdateQuantiteRequest;
use App\Models\Annonce;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Gestion des annonces par leur producteur propriétaire.
 * Le retrait se fait par changement de statut (jamais de suppression
 * physique : des commandes peuvent référencer l'annonce).
 */
class AnnonceController extends Controller
{
    /**
     * POST /api/annonces — publie une annonce (rôle producteur).
     */
    public function store(StoreAnnonceRequest $request): JsonResponse
    {
        $annonce = $request->user()->annonces()->create(
            $this->versColonnes($request->validated()) + ['statut' => 'active']
        );

        return response()->json([
            'message' => 'Annonce publiée.',
            'annonce' => $annonce->load('categorie:id,nom'),
        ], 201);
    }

    /**
     * GET /api/mes-annonces — annonces du producteur connecté (tous statuts).
     */
    public function mes(Request $request): JsonResponse
    {
        $annonces = $request->user()->annonces()
            ->with('categorie:id,nom')
            ->latest('created_at')
            ->paginate(12);

        return response()->json($annonces);
    }

    /**
     * PUT /api/annonces/{annonce} — modification par le propriétaire (RG05).
     */
    public function update(UpdateAnnonceRequest $request, Annonce $annonce): JsonResponse
    {
        $this->authorize('update', $annonce);

        $annonce->fill($this->versColonnes($request->validated()))->save();

        return response()->json([
            'message' => 'Annonce mise à jour.',
            'annonce' => $annonce->fresh()->load('categorie:id,nom'),
        ]);
    }

    /**
     * PATCH /api/annonces/{annonce}/quantite — ajuste le stock restant.
     * RG03 : jamais négatif ; à 0 l'annonce passe « epuisee ».
     */
    public function quantite(UpdateQuantiteRequest $request, Annonce $annonce): JsonResponse
    {
        $this->authorize('updateQuantite', $annonce);

        $quantite = (float) $request->validated('quantite');
        $annonce->quantite_disponible = $quantite;

        // Retour à « active » si le stock redevient positif après épuisement.
        if ($quantite > 0 && $annonce->statut === 'epuisee') {
            $annonce->statut = 'active';
        } elseif ($quantite == 0.0) {
            $annonce->statut = 'epuisee';
        }

        $annonce->save();

        return response()->json([
            'message' => 'Quantité mise à jour.',
            'annonce' => $annonce->fresh()->load('categorie:id,nom'),
        ]);
    }

    /**
     * DELETE /api/annonces/{annonce} — retrait logique (statut « retiree »).
     */
    public function destroy(Annonce $annonce): JsonResponse
    {
        $this->authorize('delete', $annonce);

        $annonce->update(['statut' => 'retiree']);

        return response()->json(['message' => 'Annonce retirée.']);
    }

    /**
     * POST /api/annonces/{annonce}/photo — image jpg/png, 2 Mo max,
     * nom de fichier généré (le nom d'origine n'est jamais conservé).
     */
    public function photo(Request $request, Annonce $annonce): JsonResponse
    {
        $this->authorize('uploadPhoto', $annonce);

        $request->validate([
            // mimetypes vérifie le contenu réel du fichier (un .php renommé .jpg est refusé).
            'photo' => ['required', 'image', 'mimetypes:image/jpeg,image/png', 'max:2048'],
        ]);

        // Nom généré aléatoirement : le nom d'origine n'est jamais utilisé.
        $nom = 'annonces/'.Str::uuid()->toString().'.'.$request->file('photo')->extension();
        Storage::disk('public')->putFileAs('annonces', $request->file('photo'), basename($nom));

        $annonce->update(['photo' => $nom]);

        return response()->json([
            'message' => 'Photo enregistrée.',
            'annonce' => $annonce->fresh()->load('categorie:id,nom'),
        ]);
    }

    /**
     * Convertit les noms de champs de l'API vers les colonnes de la table.
     * quantite → quantite_disponible, prix → prix_unitaire,
     * quantite_minimale → quantite_min.
     */
    private function versColonnes(array $donnees): array
    {
        $colonnes = [];

        $correspondance = [
            'titre' => 'titre',
            'description' => 'description',
            'categorie_id' => 'categorie_id',
            'quantite' => 'quantite_disponible',
            'unite' => 'unite',
            'prix' => 'prix_unitaire',
            'quantite_minimale' => 'quantite_min',
            'localite' => 'localite',
            'region' => 'region',
            'date_disponibilite' => 'date_disponibilite',
        ];

        foreach ($correspondance as $champApi => $colonne) {
            if (array_key_exists($champApi, $donnees)) {
                $colonnes[$colonne] = $donnees[$champApi];
            }
        }

        return $colonnes;
    }
}
