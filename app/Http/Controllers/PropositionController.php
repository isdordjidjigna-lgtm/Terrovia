<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GereCommandes;
use App\Models\Annonce;
use App\Models\Besoin;
use App\Models\Commande;
use App\Models\Proposition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Cycle de vie des propositions (S4).
 *
 * retenir() est l'opération critique : dans une transaction, la proposition
 * est marquée retenue, les autres du même besoin refusées, le besoin passe
 * à "pourvu" et une commande en_attente est créée (le stock n'est déduit
 * qu'à l'acceptation par le producteur, cf. S3).
 */
class PropositionController extends Controller
{
    use GereCommandes;

    /**
     * PATCH /api/propositions/{id}/retenir — propriétaire du besoin.
     */
    public function retenir(Request $request, Proposition $proposition): JsonResponse
    {
        $besoin = $proposition->besoin;

        if ($besoin->acheteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Seul l’acheteur à l’origine du besoin peut retenir une proposition.'], 403);
        }

        return DB::transaction(function () use ($proposition, $besoin) {
            // Verrous pessimistes sur besoin et proposition.
            $besoin = Besoin::whereKey($besoin->id)->lockForUpdate()->firstOrFail();
            $proposition = Proposition::whereKey($proposition->id)->lockForUpdate()->firstOrFail();

            if ($besoin->statut !== 'ouvert' || $besoin->estExpire()) {
                return response()->json(['message' => 'Ce besoin est expiré, annulé ou déjà pourvu.'], 409);
            }
            if ($proposition->besoin_id !== $besoin->id || $proposition->statut !== 'en_attente') {
                return response()->json(['message' => 'Cette proposition ne peut plus être retenue.'], 409);
            }
            if (Commande::where('proposition_id', $proposition->id)->exists()) {
                return response()->json(['message' => 'Une commande existe déjà pour cette proposition.'], 409);
            }

            // L'annonce liée doit être commandable : active et en stock.
            $annonce = $proposition->annonce_id ? Annonce::find($proposition->annonce_id) : null;
            if (! $annonce || $annonce->statut !== 'active' || (float) $annonce->quantite_disponible <= 0) {
                return response()->json(['message' => 'L’annonce liée à cette proposition n’est plus disponible.'], 409);
            }
            if ((float) $proposition->quantite > (float) $annonce->quantite_disponible) {
                return response()->json(['message' => 'Le stock de l’annonce est insuffisant pour cette proposition.'], 409);
            }

            // Commande en_attente : le stock sera déduit à l'acceptation (S3).
            $quantite = (float) $proposition->quantite;
            $commande = Commande::create([
                'reference' => $this->genererReference(),
                'acheteur_id' => $besoin->acheteur_id,
                'annonce_id' => $annonce->id,
                'proposition_id' => $proposition->id,
                'quantite' => $quantite,
                // Le prix proposé sert de base au montant indicatif ;
                // prix_convenu sera figé à l'acceptation.
                'prix_convenu' => null,
                'montant_indicatif' => round($quantite * (float) $proposition->prix_unitaire, 2),
                'statut' => 'en_attente',
            ]);
            $this->historiser($commande, 'aucune', 'en_attente', 'Commande créée depuis une proposition retenue.');

            // Proposition retenue, les autres refusées, besoin pourvu.
            $proposition->update(['statut' => 'retenue']);
            $besoin->propositions()->where('statut', 'en_attente')->update(['statut' => 'non_retenue']);
            $besoin->update(['statut' => 'pourvu']);

            $this->notifier(
                $proposition->producteur_id,
                'commande_creee',
                "Votre proposition sur « {$besoin->produit} » a été retenue. Commande {$commande->reference} créée : {$quantite} {$besoin->unite} à {$proposition->prix_unitaire} FCFA.",
            );
            $this->notifier(
                $besoin->acheteur_id,
                'besoin_pourvu',
                "Votre besoin « {$besoin->produit} » est pourvu. Proposition de {$proposition->producteur->nom} retenue.",
            );

            return response()->json([
                'message' => 'Proposition retenue, commande créée.',
                'commande' => $commande->fresh(),
                'besoin' => $besoin->fresh(),
            ], 201);
        });
    }

    /**
     * PATCH /api/propositions/{id}/retirer — producteur propriétaire, en attente.
     */
    public function retirer(Request $request, Proposition $proposition): JsonResponse
    {
        if ($proposition->producteur_id !== $request->user()->id) {
            return response()->json(['message' => 'Seul le producteur auteur de la proposition peut la retirer.'], 403);
        }
        if ($proposition->statut !== 'en_attente') {
            return response()->json(['message' => 'Cette proposition ne peut plus être retirée.'], 409);
        }

        // L'ENUM du script n'a pas de statut "retiree" : non_retenue est le plus proche.
        $proposition->update(['statut' => 'non_retenue']);

        return response()->json(['message' => 'Proposition retirée.', 'proposition' => $proposition->fresh()]);
    }
}
