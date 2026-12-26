<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Consultation admin des commandes (lecture seule, S3).
 */
class CommandeController extends Controller
{
    /**
     * GET /api/admin/commandes — toutes les commandes, tous statuts, filtrables.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Commande::with([
            'annonce.categorie',
            'annonce.producteur:id,nom,ville,region',
            'acheteur:id,nom,ville,region,type_acheteur',
        ])->latest('id');

        if ($statut = $request->query('statut')) {
            $query->where('statut', $statut);
        }
        if ($region = $request->query('region')) {
            $query->whereHas('annonce', fn ($q) => $q->where('region', $region));
        }
        if ($reference = $request->query('reference')) {
            $query->where('reference', 'like', '%'.$reference.'%');
        }

        return response()->json($query->paginate(15));
    }
}
