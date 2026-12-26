<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JournalAction;
use App\Models\Notification;
use App\Models\Signalement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Modération des signalements (S5) : liste et traitement.
 * Toute décision est journalisée (EF-36) et notifie l'auteur.
 */
class SignalementController extends Controller
{
    /** GET /api/admin/signalements — tous les signalements, filtre statut. */
    public function index(Request $request): JsonResponse
    {
        $query = Signalement::with([
            'auteur:id,nom',
            'annonce:id,titre',
            'compteVise:id,nom',
        ])->latest('id');

        if ($statut = $request->query('statut')) {
            $query->where('statut', $statut);
        }

        return response()->json($query->paginate(15));
    }

    /**
     * PATCH /api/admin/signalements/{id} — statut en_cours | traite | rejete.
     * decision_motif obligatoire pour traite et rejete (422 sinon).
     */
    public function traiter(Request $request, Signalement $signalement): JsonResponse
    {
        $data = $request->validate([
            'statut' => ['required', Rule::in(['en_cours', 'traite', 'rejete'])],
            'decision_motif' => ['nullable', 'string', 'max:500'],
        ]);

        $decision = $data['decision_motif'] ?? null;
        if (in_array($data['statut'], ['traite', 'rejete'], true) && ! $decision) {
            return response()->json(['message' => 'Le motif de décision est obligatoire pour traiter ou rejeter un signalement.'], 422);
        }

        DB::transaction(function () use ($request, $signalement, $data, $decision) {
            $signalement->update([
                'statut' => $data['statut'],
                'decision_motif' => $decision,
            ]);

            JournalAction::create([
                'admin_id' => $request->user()->id,
                'action' => 'traiter_signalement',
                'cible_type' => 'signalement',
                'cible_id' => $signalement->id,
                'motif' => $decision ?? 'Signalement passé en cours.',
            ]);

            // Notifier l'auteur pour les décisions finales.
            if (in_array($data['statut'], ['traite', 'rejete'], true)) {
                Notification::create([
                    'utilisateur_id' => $signalement->auteur_id,
                    'type' => 'signalement_'.$data['statut'],
                    'message' => "Votre signalement #{$signalement->id} a été {$data['statut']}. {$decision}",
                    'lu' => false,
                ]);
            }
        });

        return response()->json(['message' => 'Signalement mis à jour.', 'signalement' => $signalement->fresh()]);
    }
}
