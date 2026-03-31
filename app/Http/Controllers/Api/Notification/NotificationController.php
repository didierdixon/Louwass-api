<?php
// app/Http/Controllers/Api/Notification/NotificationController.php

namespace App\Http\Controllers\Api\Notification;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/notifications
    // Lister les notifications de l'utilisateur connecté
    public function index(Request $request): JsonResponse
    {
        $notifications = Notification::where('user_id', auth()->id())
            ->when(
                $request->boolean('non_lus'),
                fn($q) => $q->nonLu()
            )
            ->when(
                $request->filled('type'),
                fn($q) => $q->where('type', $request->type)
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $notifications->through(fn($n) => new NotificationResource($n)),
            'Notifications récupérées'
        );
    }

    // ── GET /api/v1/notifications/compteur
    // Compter les notifications non lues
    public function compteur(): JsonResponse
    {
        $total = Notification::where('user_id', auth()->id())
                             ->nonLu()
                             ->count();

        // ── Détail par type
        $details = Notification::where('user_id', auth()->id())
            ->nonLu()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return $this->success([
            'total'   => $total,
            'details' => $details,
        ], 'Compteur récupéré');
    }

    // ── PATCH /api/v1/notifications/{id}/lu
    // Marquer une notification comme lue
    public function marquerLu(int $id): JsonResponse
    {
        $notification = Notification::where('id', $id)
                                    ->where('user_id', auth()->id())
                                    ->first();

        if (!$notification) {
            return $this->notFound('Notification introuvable');
        }

        if (!$notification->lu) {
            $notification->update([
                'lu'     => true,
                'lu_le'  => now(),
            ]);
        }

        return $this->success(
            new NotificationResource($notification),
            'Notification marquée comme lue'
        );
    }

    // ── PATCH /api/v1/notifications/tout-lire
    // Marquer toutes les notifications comme lues
    public function toutLire(): JsonResponse
    {
        $nb = Notification::where('user_id', auth()->id())
                          ->nonLu()
                          ->update([
                              'lu'    => true,
                              'lu_le' => now(),
                          ]);

        return $this->success(
            ['marquees' => $nb],
            "{$nb} notification(s) marquée(s) comme lue(s)"
        );
    }

    // ── DELETE /api/v1/notifications/{id}
    // Supprimer une notification
    public function destroy(int $id): JsonResponse
    {
        $notification = Notification::where('id', $id)
                                    ->where('user_id', auth()->id())
                                    ->first();

        if (!$notification) {
            return $this->notFound('Notification introuvable');
        }

        $notification->delete();

        return $this->noContent('Notification supprimée');
    }

    // ── DELETE /api/v1/notifications/tout-supprimer
    // Supprimer toutes les notifications
    public function toutSupprimer(): JsonResponse
    {
        $nb = Notification::where('user_id', auth()->id())->delete();

        return $this->success(
            ['supprimees' => $nb],
            "{$nb} notification(s) supprimée(s)"
        );
    }

    // ── POST /api/v1/notifications/preferences
    // Modifier les préférences de notification
    public function preferences(Request $request): JsonResponse
    {
        $request->validate([
            'nouvelle_visite'    => ['boolean'],
            'visite_confirmee'   => ['boolean'],
            'nouveau_message'    => ['boolean'],
            'nouvelle_annonce'   => ['boolean'],
            'annonce_validee'    => ['boolean'],
        ]);

        // ── Stocker les préférences dans le profil user
        $prefs = array_merge(
            auth()->user()->preferences_notifications ?? [],
            $request->only([
                'nouvelle_visite',
                'visite_confirmee',
                'nouveau_message',
                'nouvelle_annonce',
                'annonce_validee',
            ])
        );

        auth()->user()->update([
            'preferences_notifications' => $prefs,
        ]);

        return $this->success($prefs, 'Préférences mises à jour');
    }
}