<?php
// app/Http/Controllers/Api/Admin/AdminAnnonceController.php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnonceDetailResource;
use App\Http\Resources\AnnonceResource;
use App\Models\Annonce;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\NotificationService;
use App\Services\EmailService;
use App\Models\Alerte;
use App\Mail\AlerteAnnonceMail;
use Illuminate\Support\Facades\Mail;



class AdminAnnonceController extends Controller
{
    use ApiResponse;
/**
 * @OA\Patch(
 *     path="/admin/annonces/{id}/valider",
 *     tags={"Admin"},
 *     summary="Valider une annonce en attente",
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Annonce validée"),
 *     @OA\Response(response=403, description="Accès refusé")
 * )
 */
    // ── GET /api/v1/admin/annonces
    // Toutes les annonces avec filtres
    public function index(Request $request): JsonResponse
    {
        $annonces = Annonce::with(['user', 'quartier', 'photos'])
            ->when(
                $request->statut,
                fn($q) => $q->where('statut', $request->statut)
            )
            ->when(
                $request->type,
                fn($q) => $q->where('type', $request->type)
            )
            ->when(
                $request->user_id,
                fn($q) => $q->where('user_id', $request->user_id)
            )
            ->when(
                $request->filled('q'),
                fn($q) => $q->where('titre', 'like', '%' . $request->q . '%')
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $annonces->through(fn($a) => new AnnonceResource($a)),
            'Annonces récupérées'
        );
    }

    // ── GET /api/v1/admin/annonces/attente
    // Annonces en attente de validation
    public function enAttente(Request $request): JsonResponse
    {
        $annonces = Annonce::with(['user', 'quartier', 'photos'])
            ->where('statut', 'en_attente')
            ->orderBy('created_at', 'asc') // Les plus anciennes en premier
            ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $annonces->through(fn($a) => new AnnonceDetailResource($a)),
            'Annonces en attente de validation'
        );
    }

    // ── PATCH /api/v1/admin/annonces/{id}/valider
    // Valider une annonce
    public function valider(int $id): JsonResponse
{
    $annonce = Annonce::find($id);
    if (!$annonce) {
        return $this->notFound('Annonce introuvable');
    }
    $annonce->update(['statut' => 'actif']);

$annonce->load('quartier');
// Déclencher les alertes correspondantes
        try {
            $alertes = Alerte::where('actif', true)
                ->where('email_notif', true)
                ->get();

            foreach ($alertes as $alerte) {
                if ($alerte->correspond($annonce)) {
                    $user = $alerte->user;
                    Mail::to($user->email)->send(new AlerteAnnonceMail($user, $annonce, $alerte));
                    $alerte->update(['derniere_notification' => now()]);
                }
            }
        } catch (\Exception $e) {
            \Log::error('Erreur alertes: ' . $e->getMessage());
        }


    // Notifications
    NotificationService::annonceValidee(
        proprietaireId: $annonce->user_id,
        annonceId:      $annonce->id,
        titreBien:      $annonce->titre
    );
    EmailService::annonceValidee($annonce);

    return $this->success(
        new AnnonceDetailResource($annonce->fresh(['user', 'quartier', 'photos'])),
        'Annonce validée et publiée avec succès'
    );
}
    // ── PATCH /api/v1/admin/annonces/{id}/rejeter
    // Rejeter une annonce
    public function rejeter(Request $request, int $id): JsonResponse
{
    $request->validate([
        'motif' => ['required', 'string', 'max:500'],
    ]);
    $annonce = Annonce::find($id);
    if (!$annonce) {
        return $this->notFound('Annonce introuvable');
    }
    $annonce->update(['statut' => 'suspendu']);

    // Notifications
    NotificationService::annonceRejetee(
        proprietaireId: $annonce->user_id,
        annonceId:      $annonce->id,
        titreBien:      $annonce->titre,
        motif:          $request->motif
    );
    EmailService::annonceRejetee($annonce, $request->motif);

    return $this->success(null, 'Annonce rejetée');
}

    // ── PATCH /api/v1/admin/annonces/{id}/suspendre
    // Suspendre une annonce active
    public function suspendre(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'motif' => ['nullable', 'string', 'max:500'],
        ]);

        $annonce = Annonce::find($id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        $annonce->update(['statut' => 'suspendu']);

        return $this->success(null, 'Annonce suspendue');
    }

    // ── DELETE /api/v1/admin/annonces/{id}
    // Supprimer définitivement une annonce
    public function destroy(int $id): JsonResponse
    {
        $annonce = Annonce::find($id);

        if (!$annonce) {
            return $this->notFound('Annonce introuvable');
        }

        $annonce->forceDelete();

        return $this->noContent('Annonce supprimée définitivement');
    }
}
