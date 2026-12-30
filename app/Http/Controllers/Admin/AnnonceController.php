<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MotifActionRequest;
use App\Models\Annonce;
use App\Models\JournalAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Modération des annonces par l'administrateur.
 * Les actions sont toujours journalisées (ENF-11) et aucune annonce
 * n'est supprimée physiquement (des commandes peuvent la référencer).
 */
class AnnonceController extends Controller
{
    /**
     * GET /api/admin/annonces — toutes les annonces, tous statuts, filtrables.
     */
    public function index(Request $request): JsonResponse
    {
        $annonces = Annonce::query()
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', $request->string('statut')))
            ->when($request->filled('region'), fn ($q) => $q->where('region', $request->string('region')))
            ->when($request->filled('categorie_id'), fn ($q) => $q->where('categorie_id', $request->integer('categorie_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $terme = '%'.$request->string('q')->trim().'%';
                $q->where(function ($sous) use ($terme) {
                    $sous->where('titre', 'like', $terme)->orWhere('description', 'like', $terme);
                });
            })
            ->with(['categorie:id,nom', 'producteur:id,nom,ville,region'])
            ->latest('created_at')
            ->paginate(min($request->integer('per_page', 15), 100));

        return response()->json($annonces);
    }

    /**
     * GET /api/admin/annonces/{annonce} — détail complet (tous statuts).
     */
    public function show(Annonce $annonce): JsonResponse
    {
        return response()->json([
            'annonce' => $annonce->load(['categorie:id,nom', 'producteur:id,nom,ville,region,telephone,email']),
        ]);
    }

    /**
     * PATCH /api/admin/annonces/{annonce}/masquer — masque une annonce.
     */
    public function masquer(MotifActionRequest $request, Annonce $annonce): JsonResponse
    {
        $annonce->update(['statut' => 'masquee']);

        $this->journaliser($request, 'masquer_annonce', $annonce->id, $request->validated('motif'));

        return response()->json([
            'message' => 'Annonce masquée.',
            'annonce' => $annonce->fresh()->load('categorie:id,nom'),
        ]);
    }

    /**
     * PATCH /api/admin/annonces/{annonce}/afficher — réaffiche une annonce masquée.
     */
    public function afficher(MotifActionRequest $request, Annonce $annonce): JsonResponse
    {
        if ($annonce->statut !== 'masquee') {
            return response()->json([
                'message' => 'Seule une annonce masquée peut être réaffichée.',
            ], 422);
        }

        $annonce->update(['statut' => 'active']);

        $this->journaliser($request, 'afficher_annonce', $annonce->id, $request->validated('motif'));

        return response()->json([
            'message' => 'Annonce réaffichée.',
            'annonce' => $annonce->fresh()->load('categorie:id,nom'),
        ]);
    }

    /**
     * DELETE /api/admin/annonces/{annonce} — retrait logique (statut « retiree »).
     */
    public function destroy(MotifActionRequest $request, Annonce $annonce): JsonResponse
    {
        $annonce->update(['statut' => 'retiree']);

        $this->journaliser($request, 'supprimer_annonce', $annonce->id, $request->validated('motif'));

        return response()->json(['message' => 'Annonce retirée.']);
    }

    /** Écrit une ligne dans journal_action (ENF-11). */
    private function journaliser(Request $request, string $action, int $cibleId, string $motif): void
    {
        JournalAction::create([
            'admin_id' => $request->user()->id,
            'action' => $action,
            'cible_type' => 'annonce',
            'cible_id' => $cibleId,
            'motif' => $motif,
        ]);
    }
}
