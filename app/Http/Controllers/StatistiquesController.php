<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Statistiques du producteur connecté (EF-43).
 */
class StatistiquesController extends Controller
{
    /**
     * GET /api/producteur/statistiques — annonces actives, commandes par
     * statut, note moyenne des avis reçus, délai moyen de réponse.
     */
    public function producteur(Request $request): JsonResponse
    {
        $producteur = $request->user();

        $commandes = Commande::whereHas('annonce', fn ($q) => $q->where('producteur_id', $producteur->id));

        // Délai moyen de réponse : created_at → accepted_at (heures).
        $delais = Commande::whereHas('annonce', fn ($q) => $q->where('producteur_id', $producteur->id))
            ->whereNotNull('accepted_at')
            ->get(['created_at', 'accepted_at'])
            ->map(fn ($c) => $c->created_at->diffInMinutes($c->accepted_at) / 60);

        $avis = $producteur->avisRecus()->where('masque', false);

        return response()->json([
            'annonces_actives' => $producteur->annonces()->where('statut', 'active')->count(),
            'commandes_par_statut' => (clone $commandes)->selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut'),
            'note_moyenne' => round((float) (clone $avis)->avg('note'), 2),
            'nombre_avis' => (clone $avis)->count(),
            'delai_moyen_reponse_heures' => $delais->isEmpty() ? null : round($delais->avg(), 1),
        ]);
    }
}
