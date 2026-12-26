<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JournalAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Journal des actions d'administration (EF-36, ENF-11).
 * Lecture seule : aucune route de modification ni de suppression.
 */
class JournalController extends Controller
{
    /**
     * GET /api/admin/journal — filtres action, admin, période ; pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = JournalAction::with('admin:id,nom')->latest('id');

        if ($action = $request->query('action')) {
            $query->where('action', $action);
        }
        if ($adminId = $request->query('admin_id')) {
            $query->where('admin_id', $adminId);
        }
        if ($debut = $request->query('date_debut')) {
            $query->whereDate('created_at', '>=', $debut);
        }
        if ($fin = $request->query('date_fin')) {
            $query->whereDate('created_at', '<=', $fin);
        }

        return response()->json($query->paginate(20));
    }
}
