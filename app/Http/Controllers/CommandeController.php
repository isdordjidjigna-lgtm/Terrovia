<?php

namespace App\Http\Controllers;

use App\Http\Requests\MotifActionRequest;
use App\Http\Requests\StoreCommandeRequest;
use App\Models\Annonce;
use App\Models\Commande;
use App\Models\HistoriqueCommande;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Commandes : demandes d'achat d'un acheteur sur une annonce (S3).
 *
 * Règles critiques :
 * - RG03/RG04 : le stock ne devient jamais négatif ; toute déduction ou
 *   restitution se fait dans une transaction avec verrouillage de la ligne
 *   annonce (lockForUpdate), ce qui sérialise les acceptations simultanées.
 * - RG08 : transitions de statut strictes, chaque changement est historisé.
 * - EF-28 / RG12 : coordonnées de l'autre partie visibles uniquement quand
 *   la commande est acceptée ou terminée.
 */
class CommandeController extends Controller
{
    /** Statuts dans lesquels les coordonnées de l'autre partie sont visibles. */
    private const STATUTS_COORDONNEES = ['acceptee', 'terminee'];

    /**
     * POST /api/commandes — l'acheteur crée une demande (statut en_attente).
     */
    public function store(StoreCommandeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $annonce = Annonce::with('producteur')->findOrFail($data['annonce_id']);
        $quantite = (float) $data['quantite'];

        // L'annonce doit être visible dans le catalogue : active et en stock.
        if ($annonce->statut !== 'active' || (float) $annonce->quantite_disponible <= 0) {
            return response()->json(['message' => 'Cette annonce n’est plus disponible.'], 422);
        }
        if ($quantite < (float) $annonce->quantite_min) {
            return response()->json([
                'message' => 'La quantité demandée est inférieure au minimum de cette annonce.',
                'quantite_min' => (float) $annonce->quantite_min,
            ], 422);
        }
        if ($quantite > (float) $annonce->quantite_disponible) {
            return response()->json([
                'message' => 'La quantité demandée dépasse le stock disponible.',
                'quantite_disponible' => (float) $annonce->quantite_disponible,
            ], 422);
        }

        $acheteur = $request->user();

        $commande = DB::transaction(function () use ($acheteur, $annonce, $quantite, $data) {
            $commande = Commande::create([
                'reference' => $this->genererReference(),
                'acheteur_id' => $acheteur->id,
                'annonce_id' => $annonce->id,
                'quantite' => $quantite,
                'prix_convenu' => null,
                'montant_indicatif' => round($quantite * (float) $annonce->prix_unitaire, 2),
                'statut' => 'en_attente',
            ]);

            $this->historiser($commande, 'aucune', 'en_attente', 'Commande créée.');

            $this->notifier(
                $annonce->producteur_id,
                'commande_creee',
                "Nouvelle demande de commande {$commande->reference} : {$quantite} {$annonce->unite} de « {$annonce->titre} ».",
            );

            return $commande;
        });

        return response()->json([
            'message' => 'Demande de commande envoyée.',
            'commande' => $commande->load(['annonce.categorie', 'acheteur:id,nom,ville,region']),
        ], 201);
    }

    /**
     * GET /api/acheteur/commandes — ses propres commandes (RG06).
     */
    public function mesCommandes(Request $request): JsonResponse
    {
        $query = Commande::where('acheteur_id', $request->user()->id)
            ->with(['annonce.categorie', 'annonce.producteur:id,nom,ville,region'])
            ->latest('id');

        if ($statut = $request->query('statut')) {
            $query->where('statut', $statut);
        }

        return response()->json($query->paginate(12));
    }

    /**
     * GET /api/producteur/commandes — demandes sur SES annonces uniquement (RG06).
     */
    public function commandesProducteur(Request $request): JsonResponse
    {
        $query = Commande::whereHas('annonce', fn ($q) => $q->where('producteur_id', $request->user()->id))
            ->with(['annonce.categorie', 'acheteur:id,nom,ville,region,type_acheteur'])
            ->latest('id');

        if ($statut = $request->query('statut')) {
            $query->where('statut', $statut);
        }

        return response()->json($query->paginate(12));
    }

    /**
     * GET /api/commandes/{id} — acheteur, producteur concerné ou admin.
     * Coordonnées de l'autre partie uniquement si acceptee/terminee (EF-28/RG12).
     */
    public function show(Request $request, Commande $commande): JsonResponse
    {
        $user = $request->user();
        $estAcheteur = $commande->acheteur_id === $user->id;
        $estProducteur = $commande->annonce->producteur_id === $user->id;
        $estAdmin = $user->role === 'admin';

        if (! $estAcheteur && ! $estProducteur && ! $estAdmin) {
            return response()->json(['message' => 'Vous n’êtes pas partie à cette commande.'], 403);
        }

        $avecCoordonnees = in_array($commande->statut, self::STATUTS_COORDONNEES, true);

        $acheteur = $commande->acheteur->only(['id', 'nom', 'ville', 'region']);
        $producteur = $commande->annonce->producteur;
        $producteurData = [
            'id' => $producteur->id,
            'nom' => $producteur->nom,
            'ville' => $producteur->ville,
            'region' => $producteur->region,
            'profil' => $producteur->profilProducteur?->only(['localite', 'region', 'description', 'types_produits']),
        ];

        if ($avecCoordonnees) {
            $acheteur = array_merge($acheteur, $commande->acheteur->only(['telephone', 'email', 'adresse']));
            $producteurData = array_merge($producteurData, $producteur->only(['telephone', 'email', 'adresse']));
        }

        return response()->json([
            'commande' => array_merge($commande->load('annonce.categorie')->toArray(), [
                'acheteur' => $acheteur,
                'producteur' => $producteurData,
                'coordonnees_visibles' => $avecCoordonnees,
            ]),
            'historique' => $commande->historiques()->latest('id')->get(),
        ]);
    }

    /**
     * PATCH /api/commandes/{id}/accepter — producteur propriétaire de l'annonce.
     * Transaction + verrou : déduction du stock et acceptation atomiques (RG04).
     */
    public function accepter(Request $request, Commande $commande): JsonResponse
    {
        $annonce = $commande->annonce;
        if ($annonce->producteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Seul le producteur de l’annonce peut accepter cette commande.'], 403);
        }

        return DB::transaction(function () use ($commande, $annonce) {
            // Verrou pessimiste : sérialise les acceptations concurrentes (RG04).
            $annonce = Annonce::whereKey($annonce->id)->lockForUpdate()->firstOrFail();
            $commande = Commande::whereKey($commande->id)->lockForUpdate()->firstOrFail();

            if ($commande->statut !== 'en_attente') {
                return response()->json(['message' => 'Cette commande ne peut plus être acceptée.'], 409);
            }

            $quantite = (float) $commande->quantite;
            $stock = (float) $annonce->quantite_disponible;

            if ($stock < $quantite) {
                return response()->json([
                    'message' => 'Stock insuffisant pour accepter cette commande.',
                    'quantite_disponible' => $stock,
                ], 409);
            }

            // Déduction du stock (RG03 : jamais négatif) + statut épuisée si 0.
            $nouveauStock = $stock - $quantite;
            $annonce->quantite_disponible = $nouveauStock > 0 ? $nouveauStock : 0;
            if ($nouveauStock <= 0) {
                $annonce->statut = 'epuisee';
            }
            $annonce->save();

            // Le prix convenu est figé : il ne suivra plus les modifications de l'annonce.
            $prix = (float) $annonce->prix_unitaire;
            $commande->update([
                'statut' => 'acceptee',
                'prix_convenu' => $prix,
                'montant_indicatif' => round($quantite * $prix, 2),
                'accepted_at' => now(),
            ]);

            $this->historiser($commande->fresh(), 'en_attente', 'acceptee', 'Acceptée par le producteur.');
            $this->notifier(
                $commande->acheteur_id,
                'commande_acceptee',
                "Votre commande {$commande->reference} a été acceptée. Le vendeur peut maintenant être contacté.",
            );

            return response()->json(['message' => 'Commande acceptée.', 'commande' => $commande->fresh()]);
        });
    }

    /**
     * PATCH /api/commandes/{id}/refuser — producteur propriétaire, motif obligatoire.
     */
    public function refuser(MotifActionRequest $request, Commande $commande): JsonResponse
    {
        $annonce = $commande->annonce;
        if ($annonce->producteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Seul le producteur de l’annonce peut refuser cette commande.'], 403);
        }

        return DB::transaction(function () use ($request, $commande) {
            $commande = Commande::whereKey($commande->id)->lockForUpdate()->firstOrFail();

            if ($commande->statut !== 'en_attente') {
                return response()->json(['message' => 'Cette commande ne peut plus être refusée.'], 409);
            }

            $motif = $request->validated('motif');
            $this->changerStatut($commande, 'refusee', $motif);
            $commande->update(['motif' => $motif]);

            $this->notifier(
                $commande->acheteur_id,
                'commande_refusee',
                "Votre commande {$commande->reference} a été refusée. Motif : {$motif}",
            );

            return response()->json(['message' => 'Commande refusée.', 'commande' => $commande->fresh()]);
        });
    }

    /**
     * PATCH /api/commandes/{id}/annuler — acheteur ou producteur concerné.
     * Si la commande était acceptée, le stock est restitué dans la même transaction.
     */
    public function annuler(MotifActionRequest $request, Commande $commande): JsonResponse
    {
        $user = $request->user();
        $estAcheteur = $commande->acheteur_id === $user->id;
        $estProducteur = $commande->annonce->producteur_id === $user->id;
        if (! $estAcheteur && ! $estProducteur) {
            return response()->json(['message' => 'Seules les parties à la commande peuvent l’annuler.'], 403);
        }

        $motif = $request->validated('motif');

        return DB::transaction(function () use ($commande, $motif, $estAcheteur) {
            $commande = Commande::whereKey($commande->id)->lockForUpdate()->firstOrFail();
            $annonce = Annonce::whereKey($commande->annonce_id)->lockForUpdate()->firstOrFail();

            if (! in_array($commande->statut, ['en_attente', 'acceptee'], true)) {
                return response()->json(['message' => 'Cette commande ne peut plus être annulée.'], 409);
            }

            $etaitAcceptee = $commande->statut === 'acceptee';

            // Restitution du stock si la commande avait été acceptée (RG04).
            if ($etaitAcceptee) {
                $annonce->quantite_disponible = (float) $annonce->quantite_disponible + (float) $commande->quantite;
                // Si l'annonce avait été épuisée par cette commande, elle redevient active.
                if ($annonce->statut === 'epuisee') {
                    $annonce->statut = 'active';
                }
                $annonce->save();
            }

            $ancien = $commande->statut;
            $commande->update(['statut' => 'annulee', 'motif' => $motif]);
            $this->historiser($commande->fresh(), $ancien, 'annulee', $motif);

            // Notification à l'autre partie.
            $destinataire = $estAcheteur ? $annonce->producteur_id : $commande->acheteur_id;
            $this->notifier($destinataire, 'commande_annulee', "La commande {$commande->reference} a été annulée. Motif : {$motif}");

            return response()->json(['message' => 'Commande annulée.', 'commande' => $commande->fresh()]);
        });
    }

    /**
     * PATCH /api/commandes/{id}/confirmer-reception — acheteur, depuis acceptee.
     */
    public function confirmerReception(Request $request, Commande $commande): JsonResponse
    {
        if ($commande->acheteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Seul l’acheteur de la commande peut confirmer la réception.'], 403);
        }

        return DB::transaction(function () use ($commande) {
            $commande = Commande::whereKey($commande->id)->lockForUpdate()->firstOrFail();

            if ($commande->statut !== 'acceptee') {
                return response()->json(['message' => 'Seule une commande acceptée peut être terminée.'], 409);
            }

            $commande->update(['statut' => 'terminee', 'terminated_at' => now()]);
            $this->historiser($commande->fresh(), 'acceptee', 'terminee', 'Réception confirmée par l’acheteur.');

            $this->notifier(
                $commande->annonce->producteur_id,
                'commande_terminee',
                "La commande {$commande->reference} est terminée. Merci pour votre confiance.",
            );

            return response()->json(['message' => 'Réception confirmée.', 'commande' => $commande->fresh()]);
        });
    }

    /**
     * Écrit une ligne dans historique_commande (RG08).
     * NB : la table n'a pas de colonne auteur — l'acteur est implicite
     * (seule une partie peut déclencher chaque transition).
     */
    private function historiser(Commande $commande, string $ancien, string $nouveau, ?string $motif): void
    {
        HistoriqueCommande::create([
            'commande_id' => $commande->id,
            'ancien_statut' => $ancien,
            'nouveau_statut' => $nouveau,
            'motif' => $motif,
        ]);
    }

    /** Transition de statut + historique (utilisé par refuser). */
    private function changerStatut(Commande $commande, string $nouveau, ?string $motif): void
    {
        $ancien = $commande->statut;
        $commande->update(['statut' => $nouveau]);
        $this->historiser($commande->fresh(), $ancien, $nouveau, $motif);
    }

    private function notifier(int $utilisateurId, string $type, string $message): void
    {
        Notification::create([
            'utilisateur_id' => $utilisateurId,
            'type' => $type,
            'message' => $message,
            'lu' => false,
        ]);
    }

    /** Référence unique lisible : CMD-YYMMDD-XXXXXX (≤ 20 caractères). */
    private function genererReference(): string
    {
        do {
            $reference = 'CMD-'.now()->format('ymd').'-'.strtoupper(Str::random(6));
        } while (Commande::where('reference', $reference)->exists());

        return $reference;
    }
}
