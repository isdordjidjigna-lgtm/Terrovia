<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MotifActionRequest;
use App\Models\JournalAction;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Administration des comptes (réservé au rôle admin).
 */
class UtilisateurController extends Controller
{
    /**
     * GET /api/admin/utilisateurs — liste paginée avec recherche et filtres.
     * Paramètres : q (nom/email/téléphone), role, statut.
     */
    public function index(Request $request): JsonResponse
    {
        $utilisateurs = Utilisateur::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $recherche = '%'.$request->string('q')->trim().'%';
                $query->where(function ($sousRequete) use ($recherche) {
                    $sousRequete->where('nom', 'like', $recherche)
                        ->orWhere('email', 'like', $recherche)
                        ->orWhere('telephone', 'like', $recherche);
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')))
            ->when($request->filled('statut'), fn ($query) => $query->where('statut', $request->string('statut')))
            ->orderByDesc('created_at')
            ->paginate(15);

        return response()->json($utilisateurs);
    }

    /**
     * PATCH /api/admin/utilisateurs/{id}/suspendre — suspend un compte.
     * Motif obligatoire, tracé dans journal_action.
     */
    public function suspendre(MotifActionRequest $request, int $id): JsonResponse
    {
        $cible = $this->trouverUtilisateur($id);

        // Un administrateur ne peut pas suspendre son propre compte.
        if ($cible->id === $request->user()->id) {
            return response()->json([
                'message' => 'Vous ne pouvez pas suspendre votre propre compte.',
            ], 403);
        }

        $cible->update(['statut' => 'suspendu']);

        // Révocation immédiate de tous les jetons Sanctum de l'utilisateur.
        $cible->tokens()->delete();

        $this->journaliser($request, 'suspendre_utilisateur', $cible->id, $request->validated('motif'));

        return response()->json([
            'message' => 'Compte suspendu.',
            'utilisateur' => $cible->fresh(),
        ]);
    }

    /**
     * PATCH /api/admin/utilisateurs/{id}/reactiver — réactive un compte.
     */
    public function reactiver(MotifActionRequest $request, int $id): JsonResponse
    {
        $cible = $this->trouverUtilisateur($id);

        $cible->update(['statut' => 'actif']);

        $this->journaliser($request, 'reactiver_utilisateur', $cible->id, $request->validated('motif'));

        return response()->json([
            'message' => 'Compte réactivé.',
            'utilisateur' => $cible->fresh(),
        ]);
    }

    private function trouverUtilisateur(int $id): Utilisateur
    {
        return Utilisateur::findOrFail($id);
    }

    /** Écrit une ligne dans journal_action (ENF-11). */
    private function journaliser(Request $request, string $action, int $cibleId, string $motif): void
    {
        JournalAction::create([
            'admin_id' => $request->user()->id,
            'action' => $action,
            'cible_type' => 'utilisateur',
            'cible_id' => $cibleId,
            'motif' => $motif,
        ]);
    }
}
