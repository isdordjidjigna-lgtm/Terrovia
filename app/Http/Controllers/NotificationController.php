<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notifications de l'utilisateur connecté (S5).
 * Une notification n'est visible que par son destinataire.
 */
class NotificationController extends Controller
{
    /** GET /api/notifications — les siennes, non lues d'abord. */
    public function index(Request $request): JsonResponse
    {
        $notifications = Notification::where('utilisateur_id', $request->user()->id)
            ->orderBy('lu')          // false (non lues) d'abord
            ->latest('id')
            ->paginate(15);

        return response()->json($notifications);
    }

    /** PATCH /api/notifications/{id}/lue — marquer comme lue. */
    public function marquerLue(Request $request, Notification $notification): JsonResponse
    {
        if ($notification->utilisateur_id !== $request->user()->id) {
            return response()->json(['message' => 'Notification introuvable.'], 404);
        }
        $notification->update(['lu' => true]);

        return response()->json(['message' => 'Notification marquée comme lue.', 'notification' => $notification->fresh()]);
    }

    /** PATCH /api/notifications/tout-lire — tout marquer comme lu. */
    public function toutLire(Request $request): JsonResponse
    {
        $nb = Notification::where('utilisateur_id', $request->user()->id)
            ->where('lu', false)
            ->update(['lu' => true]);

        return response()->json(['message' => "{$nb} notification(s) marquée(s) comme lue(s)."]);
    }
}
