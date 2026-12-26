<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAvisRequest;
use App\Models\Avis;
use App\Models\Commande;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Avis après une commande terminée (EF-34) et consultation publique (EF-35).
 */
class AvisController extends Controller
{
    /**
     * POST /api/commandes/{id}/avis — l'acheteur ou le producteur de la
     * commande évalue l'autre partie. Un seul avis par auteur et par commande.
     */
    public function store(StoreAvisRequest $request, Commande $commande): JsonResponse
    {
        $user = $request->user();
        $estAcheteur = $commande->acheteur_id === $user->id;
        $estProducteur = $commande->annonce->producteur_id === $user->id;

        if (! $estAcheteur && ! $estProducteur) {
            return response()->json(['message' => 'Seules les parties à la commande peuvent laisser un avis.'], 403);
        }
        if ($commande->statut !== 'terminee') {
            return response()->json(['message' => 'Un avis ne peut être laissé qu’après la fin de la commande.'], 409);
        }

        $destinataireId = $estAcheteur ? $commande->annonce->producteur_id : $commande->acheteur_id;

        if (Avis::where('commande_id', $commande->id)->where('auteur_id', $user->id)->exists()) {
            return response()->json(['message' => 'Vous avez déjà laissé un avis pour cette commande.'], 409);
        }

        $data = $request->validated();

        $avis = DB::transaction(function () use ($commande, $user, $destinataireId, $data) {
            $avis = Avis::create([
                'commande_id' => $commande->id,
                'auteur_id' => $user->id,
                'destinataire_id' => $destinataireId,
                'note' => $data['note'],
                'commentaire' => $data['commentaire'] ?? null,
                'masque' => false,
            ]);

            \App\Models\Notification::create([
                'utilisateur_id' => $destinataireId,
                'type' => 'avis_recu',
                'message' => "Vous avez reçu un avis de {$user->nom} (note : {$data['note']}/5).",
                'lu' => false,
            ]);

            return $avis;
        });

        return response()->json(['message' => 'Avis enregistré.', 'avis' => $avis], 201);
    }

    /**
     * GET /api/producteurs/{id}/avis — avis publics d'un producteur
     * (masqués exclus), paginés, avec note moyenne et nombre.
     */
    public function avisProducteur(Utilisateur $producteur): JsonResponse
    {
        $query = Avis::where('destinataire_id', $producteur->id)
            ->where('masque', false)
            ->with('auteur:id,nom')
            ->latest('id');

        $stats = (clone $query)->selectRaw('COUNT(*) as total, AVG(note) as moyenne')->first();

        return response()->json([
            'producteur' => $producteur->only(['id', 'nom', 'ville', 'region']),
            'note_moyenne' => $stats->moyenne ? round((float) $stats->moyenne, 2) : null,
            'nombre_avis' => (int) $stats->total,
            'avis' => $query->paginate(10),
        ]);
    }
}
