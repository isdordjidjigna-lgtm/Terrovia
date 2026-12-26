<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Besoin;
use App\Models\Commande;
use App\Models\Avis;
use App\Models\Signalement;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;

/**
 * Indicateurs globaux du tableau de bord admin (EF-43).
 * Requêtes agrégées COUNT/GROUP BY — aucune boucle par ligne.
 */
class IndicateursController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'comptes' => [
                'total' => Utilisateur::count(),
                'par_role' => Utilisateur::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role'),
                'par_statut' => Utilisateur::selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut'),
            ],
            'annonces_actives' => Annonce::where('statut', 'active')->count(),
            'besoins_ouverts' => Besoin::ouvert()->count(),
            'commandes_par_statut' => Commande::selectRaw('statut, COUNT(*) as total')->groupBy('statut')->pluck('total', 'statut'),
            'signalements_en_attente' => Signalement::where('statut', 'ouvert')->count(),
            'avis_masques' => Avis::where('masque', true)->count(),
        ]);
    }
}
