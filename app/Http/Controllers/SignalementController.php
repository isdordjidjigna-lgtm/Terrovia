<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSignalementRequest;
use App\Models\Annonce;
use App\Models\Signalement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Signalements par les utilisateurs (EF-32) et suivi de ses propres
 * signalements (EF-33). Cible : une annonce OU un compte, jamais les deux.
 */
class SignalementController extends Controller
{
    /** POST /api/signalements — signaler une annonce ou un compte. */
    public function store(StoreSignalementRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        // Pas d'auto-signalement.
        if (isset($data['compte_vise_id']) && (int) $data['compte_vise_id'] === $user->id) {
            return response()->json(['message' => 'Vous ne pouvez pas vous signaler vous-même.'], 422);
        }
        if (isset($data['annonce_id'])) {
            $annonce = Annonce::findOrFail($data['annonce_id']);
            if ($annonce->producteur_id === $user->id) {
                return response()->json(['message' => 'Vous ne pouvez pas signaler votre propre annonce.'], 422);
            }
        }

        // Pas deux signalements ouverts sur la même cible.
        $dejaOuvert = Signalement::where('auteur_id', $user->id)
            ->where('statut', 'ouvert')
            ->where(function ($q) use ($data) {
                if (isset($data['annonce_id'])) {
                    $q->where('annonce_id', $data['annonce_id']);
                } else {
                    $q->where('compte_vise_id', $data['compte_vise_id']);
                }
            })->exists();

        if ($dejaOuvert) {
            return response()->json(['message' => 'Vous avez déjà un signalement ouvert sur cette cible.'], 409);
        }

        $signalement = Signalement::create([
            'auteur_id' => $user->id,
            'annonce_id' => $data['annonce_id'] ?? null,
            'compte_vise_id' => $data['compte_vise_id'] ?? null,
            'motif' => $data['motif'],
            'description' => $data['description'] ?? null,
            'statut' => 'ouvert',
        ]);

        return response()->json(['message' => 'Signalement enregistré.', 'signalement' => $signalement], 201);
    }

    /** GET /api/mes-signalements — ses propres signalements. */
    public function mes(Request $request): JsonResponse
    {
        $query = Signalement::where('auteur_id', $request->user()->id)
            ->with([
                'annonce:id,titre',
                'compteVise:id,nom',
            ])
            ->latest('id');

        if ($statut = $request->query('statut')) {
            $query->where('statut', $statut);
        }

        return response()->json($query->paginate(15));
    }
}
