<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MotifActionRequest;
use App\Models\Avis;
use App\Models\JournalAction;
use Illuminate\Http\JsonResponse;

/**
 * Modération des avis (S5) : masquer/afficher uniquement.
 * Aucune route ne permet de modifier le contenu ou la note (EF-35).
 */
class AvisController extends Controller
{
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
