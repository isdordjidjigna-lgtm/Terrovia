<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GereCommandes;
use App\Http\Requests\MotifActionRequest;
use App\Http\Requests\StoreBesoinRequest;
use App\Http\Requests\StorePropositionRequest;
use App\Models\Annonce;
use App\Models\Besoin;
use App\Models\Proposition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Besoins d'achat et propositions (S4).
 *
 * Un besoin passe par les statuts du script SQL : ouvert → pourvu | expire.
 * L'annulation réutilise 'annule' (ENUM étendu — voir migration S4).
 * L'expiration est paresseuse : un besoin échu est exclu des lectures même
 * si la commande besoins:expirer n'a pas encore tourné.
 */
class BesoinController extends Controller
{
    use GereCommandes;

    // ---------------- Acheteur ----------------

    /** POST /api/besoins — publier un besoin d'achat. */
    public function store(StoreBesoinRequest $request): JsonResponse
    {
        $data = $request->validated();

        $besoin = Besoin::create([
            'acheteur_id' => $request->user()->id,
            'categorie_id' => $data['categorie_id'],
            'produit' => $data['produit'],
            'description' => $data['description'] ?? null,
            'quantite' => $data['quantite'],
            'unite' => $data['unite'],
            'lieu_livraison' => $data['lieu_livraison'],
            'date_souhaitee' => $data['date_souhaitee'] ?? $data['date_expiration'],
            'budget_indicatif' => $data['budget_indicatif'] ?? null,
            'date_expiration' => $data['date_expiration'],
            'statut' => 'ouvert',
        ]);

        return response()->json(['message' => 'Besoin publié.', 'besoin' => $besoin->load('categorie')], 201);
    }

    /** GET /api/acheteur/besoins — ses besoins, filtre statut, avec nb propositions. */
    public function mesBesoins(Request $request): JsonResponse
    {
        $query = Besoin::where('acheteur_id', $request->user()->id)
            ->with('categorie')
            ->withCount('propositions')
            ->latest('id');

        if ($statut = $request->query('statut')) {
            $query->where('statut', $statut);
        }

        return response()->json($query->paginate(12));
    }

    /** PATCH /api/besoins/{id}/annuler — propriétaire, motif obligatoire, besoin ouvert. */
    public function annuler(MotifActionRequest $request, Besoin $besoin): JsonResponse
    {
        if ($besoin->acheteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Seul l’acheteur à l’origine du besoin peut l’annuler.'], 403);
        }
        if ($besoin->statut !== 'ouvert' || $besoin->estExpire()) {
            return response()->json(['message' => 'Ce besoin ne peut plus être annulé.'], 409);
        }

        $motif = $request->validated('motif');
        $besoin->update(['statut' => 'annule']);

        // Les propositions encore en attente deviennent non retenues.
        $besoin->propositions()->where('statut', 'en_attente')->update(['statut' => 'non_retenue']);

        return response()->json(['message' => 'Besoin annulé.', 'besoin' => $besoin->fresh()]);
    }

    /** GET /api/besoins/{id}/propositions — propositions reçues (propriétaire seul). */
    public function propositions(Request $request, Besoin $besoin): JsonResponse
    {
        if ($besoin->acheteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Seul l’acheteur à l’origine du besoin peut voir ses propositions.'], 403);
        }

        $propositions = $besoin->propositions()
            ->with([
                'producteur:id,nom,ville,region',
                'annonce:id,titre,prix_unitaire,quantite_disponible,unite,localite,region',
            ])
            ->latest('id')
            ->get();

        return response()->json(['besoin' => $besoin->only(['id', 'produit', 'statut', 'quantite', 'unite']), 'propositions' => $propositions]);
    }

    // ---------------- Producteur : consultation du catalogue de besoins ----------------

    /** GET /api/besoins — besoins réellement ouverts, filtres, tri par date limite. */
    public function index(Request $request): JsonResponse
    {
        $query = Besoin::ouvert()
            ->with('categorie:id,nom')
            ->with('acheteur:id,nom,ville,region')
            ->withCount('propositions')
            ->orderBy('date_expiration');

        if ($categorieId = $request->query('categorie_id')) {
            $query->where('categorie_id', $categorieId);
        }
        // La table besoin n'a pas de colonne region : on filtre sur le lieu de livraison.
        if ($region = $request->query('region')) {
            $query->where('lieu_livraison', 'like', '%'.$region.'%');
        }
        if ($quantiteMin = $request->query('quantite_min')) {
            $query->where('quantite', '>=', $quantiteMin);
        }
        if ($q = trim((string) $request->query('q', ''))) {
            $query->where(fn ($s) => $s->where('produit', 'like', '%'.$q.'%')
                ->orWhere('description', 'like', '%'.$q.'%'));
        }

        return response()->json($query->paginate(12));
    }

    /** GET /api/besoins/{id} — détail d'un besoin ouvert (404 si clos/expiré). */
    public function show(Besoin $besoin): JsonResponse
    {
        if ($besoin->statut !== 'ouvert' || $besoin->estExpire()) {
            return response()->json(['message' => 'Besoin introuvable.'], 404);
        }

        return response()->json([
            'besoin' => $besoin->load(['categorie:id,nom', 'acheteur:id,nom,ville,region'])
                ->loadCount('propositions'),
        ]);
    }

    /** POST /api/besoins/{id}/propositions — une proposition par producteur et par besoin. */
    public function proposer(StorePropositionRequest $request, Besoin $besoin): JsonResponse
    {
        if ($besoin->statut !== 'ouvert' || $besoin->estExpire()) {
            return response()->json(['message' => 'Ce besoin est expiré, annulé ou déjà pourvu.'], 409);
        }

        $producteur = $request->user();
        $data = $request->validated();

        // Une seule proposition par producteur et par besoin (UNIQUE en base aussi).
        if (Proposition::where('besoin_id', $besoin->id)->where('producteur_id', $producteur->id)->exists()) {
            return response()->json(['message' => 'Vous avez déjà proposé pour ce besoin.'], 409);
        }

        $annonce = Annonce::findOrFail($data['annonce_id']);

        // L'annonce doit appartenir au producteur connecté.
        if ($annonce->producteur_id !== $producteur->id) {
            return response()->json(['message' => 'Vous ne pouvez proposer que vos propres annonces.'], 403);
        }
        if ($annonce->statut !== 'active' || (float) $annonce->quantite_disponible <= 0) {
            return response()->json(['message' => 'Cette annonce n’est plus disponible.'], 422);
        }
        if ((float) $data['quantite'] > (float) $annonce->quantite_disponible) {
            return response()->json([
                'message' => 'La quantité proposée dépasse le stock de l’annonce.',
                'quantite_disponible' => (float) $annonce->quantite_disponible,
            ], 422);
        }

        $proposition = DB::transaction(function () use ($besoin, $producteur, $annonce, $data) {
            $proposition = Proposition::create([
                'besoin_id' => $besoin->id,
                'producteur_id' => $producteur->id,
                'annonce_id' => $annonce->id,
                'quantite' => $data['quantite'],
                'prix_unitaire' => $data['prix_unitaire'],
                'message' => $data['message'] ?? null,
                'statut' => 'en_attente',
            ]);

            $this->notifier(
                $besoin->acheteur_id,
                'proposition_recue',
                "Nouvelle proposition sur votre besoin « {$besoin->produit} » : {$data['quantite']} {$besoin->unite} à {$data['prix_unitaire']} FCFA.",
            );

            return $proposition;
        });

        return response()->json(['message' => 'Proposition envoyée.', 'proposition' => $proposition], 201);
    }

    // ---------------- Producteur : suivi de ses propositions ----------------

    /** GET /api/producteur/propositions — ses propositions et leur statut. */
    public function mesPropositions(Request $request): JsonResponse
    {
        $query = Proposition::where('producteur_id', $request->user()->id)
            ->with([
                'besoin:id,produit,quantite,unite,statut,date_expiration',
                'annonce:id,titre',
                'commande:id,reference,statut',
            ])
            ->latest('id');

        if ($statut = $request->query('statut')) {
            $query->where('statut', $statut);
        }

        return response()->json($query->paginate(12));
    }
}
