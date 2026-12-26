<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogueRequest;
use App\Models\Annonce;
use App\Models\Categorie;
use Illuminate\Http\JsonResponse;

/**
 * Catalogue public : annonces disponibles, catégories et détail.
 * Aucune authentification requise. Les coordonnées privées des
 * producteurs ne sont jamais exposées (RG12).
 */
class CatalogueController extends Controller
{
    /**
     * GET /api/categories — toutes les catégories.
     */
    public function categories(): JsonResponse
    {
        return response()->json([
            'categories' => Categorie::orderBy('nom')->get(['id', 'nom', 'description']),
        ]);
    }

    /**
     * GET /api/annonces — catalogue public paginé (12/page).
     *
     * Filtres : q, categorie_id, region, localite, prix_min, prix_max,
     * quantite_min, disponible. Tri : date_desc (défaut), prix_asc, prix_desc.
     * Seules les annonces « active » avec stock > 0 sont listées
     * (disponible=0/false inclut aussi les annonces actives à stock nul).
     */
    public function index(CatalogueRequest $request): JsonResponse
    {
        $filtres = $request->validated();

        $query = Annonce::query()
            ->where('statut', 'active')
            ->with(['categorie:id,nom', 'producteur:id,nom,ville,region'])
            ->when($filtres['q'] ?? null, function ($q) use ($filtres) {
                // Recherche paramétrée : aucune injection SQL possible.
                $terme = '%'.$filtres['q'].'%';
                $q->where(function ($sous) use ($terme) {
                    $sous->where('titre', 'like', $terme)
                        ->orWhere('description', 'like', $terme);
                });
            })
            ->when($filtres['categorie_id'] ?? null, fn ($q, $v) => $q->where('categorie_id', $v))
            ->when($filtres['region'] ?? null, fn ($q, $v) => $q->where('region', $v))
            ->when($filtres['localite'] ?? null, fn ($q, $v) => $q->where('localite', 'like', '%'.$v.'%'))
            ->when($filtres['prix_min'] ?? null, fn ($q, $v) => $q->where('prix_unitaire', '>=', $v))
            ->when($filtres['prix_max'] ?? null, fn ($q, $v) => $q->where('prix_unitaire', '<=', $v))
            ->when($filtres['quantite_min'] ?? null, fn ($q, $v) => $q->where('quantite_disponible', '>=', $v))
            ->when(
                ! isset($filtres['disponible']) || filter_var($filtres['disponible'], FILTER_VALIDATE_BOOLEAN),
                fn ($q) => $q->where('quantite_disponible', '>', 0)
            );

        // Tri strictement contrôlé : toute autre valeur a déjà été refusée en 422.
        match ($filtres['tri'] ?? 'date_desc') {
            'prix_asc' => $query->orderBy('prix_unitaire'),
            'prix_desc' => $query->orderByDesc('prix_unitaire'),
            default => $query->latest('created_at'),
        };

        return response()->json($query->paginate(12));
    }

    /**
     * GET /api/annonces/{annonce} — détail public + infos publiques du
     * producteur. Jamais téléphone, e-mail ni adresse (RG12).
     */
    public function show(Annonce $annonce): JsonResponse
    {
        // Une annonce non active n'est pas visible publiquement.
        abort_if($annonce->statut !== 'active', 404);

        $annonce->loadMissing(['categorie', 'producteur.profilProducteur']);

        $profil = $annonce->producteur->profilProducteur;

        // Note moyenne publique du producteur (avis non masqués, EF-35).
        $statsAvis = $annonce->producteur->avisRecus()
            ->where('masque', false)
            ->selectRaw('COUNT(*) as total, AVG(note) as moyenne')
            ->first();

        return response()->json([
            'annonce' => [
                'id' => $annonce->id,
                'titre' => $annonce->titre,
                'description' => $annonce->description,
                'quantite_disponible' => $annonce->quantite_disponible,
                'unite' => $annonce->unite,
                'prix_unitaire' => $annonce->prix_unitaire,
                'quantite_min' => $annonce->quantite_min,
                'localite' => $annonce->localite,
                'region' => $annonce->region,
                'date_disponibilite' => $annonce->date_disponibilite,
                'photo' => $annonce->photo,
                'statut' => $annonce->statut,
                'created_at' => $annonce->created_at,
                'categorie' => $annonce->categorie?->only(['id', 'nom', 'description']),
                // Informations publiques uniquement (RG12).
                'producteur' => [
                    'nom' => $annonce->producteur->nom,
                    'ville' => $annonce->producteur->ville,
                    'region' => $annonce->producteur->region,
                    'profil' => $profil ? $profil->only(['localite', 'region', 'description', 'types_produits']) : null,
                    'note_moyenne' => $statsAvis->moyenne ? round((float) $statsAvis->moyenne, 2) : null,
                    'nombre_avis' => (int) $statsAvis->total,
                ],
            ],
        ]);
    }
}
