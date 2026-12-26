<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Besoin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Consultation admin des besoins d'achat (lecture seule, S4).
 */
class BesoinController extends Controller
{
    /**
     * GET /api/admin/besoins — tous les besoins, filtres, pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Besoin::with([
            'categorie:id,nom',
            'acheteur:id,nom,ville,region,type_acheteur',
        ])->withCount('propositions')->latest('id');

        if ($statut = $request->query('statut')) {
            $query->where('statut', $statut);
        }
        if ($categorieId = $request->query('categorie_id')) {
            $query->where('categorie_id', $categorieId);
        }
        if ($q = trim((string) $request->query('q', ''))) {
            $query->where('produit', 'like', '%'.$q.'%');
        }

        return response()->json($query->paginate(15));
    }
}
