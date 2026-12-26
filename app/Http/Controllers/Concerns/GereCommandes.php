<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Commande;
use App\Models\HistoriqueCommande;
use App\Models\Notification;
use Illuminate\Support\Str;

/**
 * Helpers partagés pour la création et le suivi des commandes (S3/S4) :
 * référence unique, historique des statuts (RG08) et notifications.
 */
trait GereCommandes
{
    /** Écrit une ligne dans historique_commande. */
    private function historiser(Commande $commande, string $ancien, string $nouveau, ?string $motif): void
    {
        HistoriqueCommande::create([
            'commande_id' => $commande->id,
            'ancien_statut' => $ancien,
            'nouveau_statut' => $nouveau,
            'motif' => $motif,
        ]);
    }

    /** Transition de statut + historique. */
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
