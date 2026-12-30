<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MotifActionRequest;
use App\Models\Avis;
use App\Models\JournalAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Modération des avis (S5) : liste, masquer/afficher uniquement.
 * Aucune route ne permet de modifier le contenu ou la note (EF-35).
 */
class AvisController extends Controller
{
    /**
     * GET /api/admin/avis — liste paginée des avis.
     * Filtres : masque (true/false), destinataire_id, q (commentaire).
     */
    public function index(Request $request): JsonResponse
    {
        $avis = Avis::with([
            'auteur:id,nom',
            'destinataire:id,nom',
            'commande.annonce:id,titre',
        ])
            ->when($request->filled('masque'), fn ($q) => $q->where('masque', $request->boolean('masque')))
            ->when($request->filled('destinataire_id'), fn ($q) => $q->where('destinataire_id', $request->integer('destinataire_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where('commentaire', 'like', '%'.$request->string('q')->trim().'%');
            })
            ->latest('id')
            ->paginate(15);

        return response()->json($avis);
    }

    /** PATCH /api/admin/avis/{avis}/masquer — motif obligatoire, journalisé. */
    public function masquer(MotifActionRequest $request, Avis $avis): JsonResponse
    {
        return $this->basculer($request, $avis, true);
    }

    /** PATCH /api/admin/avis/{avis}/afficher — motif obligatoire, journalisé. */
    public function afficher(MotifActionRequest $request, Avis $avis): JsonResponse
    {
        return $this->basculer($request, $avis, false);
    }

    private function basculer(MotifActionRequest $request, Avis $avis, bool $masquer): JsonResponse
    {
        $avis->update(['masque' => $masquer]);

        JournalAction::create([
            'admin_id' => $request->user()->id,
            'action' => $masquer ? 'masquer_avis' : 'afficher_avis',
            'cible_type' => 'avis',
            'cible_id' => $avis->id,
            'motif' => $request->validated('motif'),
        ]);

        return response()->json([
            'message' => $masquer ? 'Avis masqué.' : 'Avis affiché.',
            'avis' => $avis->fresh(),
        ]);
    }
}
