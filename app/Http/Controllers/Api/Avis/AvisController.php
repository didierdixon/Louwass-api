<?php
// app/Http/Controllers/Api/Avis/AvisController.php

namespace App\Http\Controllers\Api\Avis;

use App\Http\Controllers\Controller;
use App\Http\Resources\AvisResource;
use App\Models\AvisProprietaire;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvisController extends Controller
{
    use ApiResponse;

    // ── POST /api/v1/avis
    // Laisser un avis sur un propriétaire
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'proprietaire_id'    => ['required', 'exists:users,id'],
            'annonce_id'         => ['nullable', 'exists:annonces,id'],
            'note'               => ['required', 'integer', 'min:1', 'max:5'],
            'commentaire'        => ['nullable', 'string', 'max:1000'],
            'note_communication' => ['nullable', 'integer', 'min:1', 'max:5'],
            'note_ponctualite'   => ['nullable', 'integer', 'min:1', 'max:5'],
            'note_conformite'    => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        // ── Vérifier qu'on ne s'évalue pas soi-même
        if ($request->proprietaire_id === auth()->id()) {
            return $this->error(
                'Vous ne pouvez pas laisser un avis sur vous-même',
                400
            );
        }

        // ── Vérifier que la cible est bien un propriétaire
        $proprietaire = User::find($request->proprietaire_id);

        if (!$proprietaire->isBailleur()) {
            return $this->error(
                'Vous ne pouvez laisser un avis que sur un propriétaire ou une agence',
                400
            );
        }

        // ── Vérifier si avis déjà laissé
        $dejaAvis = AvisProprietaire::where('auteur_id', auth()->id())
                                    ->where('proprietaire_id', $request->proprietaire_id)
                                    ->exists();

        if ($dejaAvis) {
            return $this->error(
                'Vous avez déjà laissé un avis sur ce propriétaire',
                409
            );
        }

        $avis = AvisProprietaire::create([
            'auteur_id'          => auth()->id(),
            'proprietaire_id'    => $request->proprietaire_id,
            'annonce_id'         => $request->annonce_id,
            'note'               => $request->note,
            'commentaire'        => $request->commentaire,
            'note_communication' => $request->note_communication,
            'note_ponctualite'   => $request->note_ponctualite,
            'note_conformite'    => $request->note_conformite,
            'statut'             => 'en_attente',
        ]);

        $avis->load(['auteur', 'annonce']);

        return $this->created(
            new AvisResource($avis),
            'Avis publié avec succès. Il sera visible après validation.'
        );
    }

    // ── GET /api/v1/avis/{user_id}
    // Lire les avis d'un propriétaire
    public function index(int $userId, Request $request): JsonResponse
    {
        $proprietaire = User::find($userId);

        if (!$proprietaire) {
            return $this->notFound('Utilisateur introuvable');
        }

        $avis = AvisProprietaire::with(['auteur', 'annonce'])
            ->where('proprietaire_id', $userId)
            ->approuve()
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 10);

        // ── Statistiques des avis
        $stats = AvisProprietaire::where('proprietaire_id', $userId)
                                 ->approuve();

        return $this->success([
            'proprietaire' => [
                'id'           => $proprietaire->id,
                'nom'          => $proprietaire->prenom
                               . ' ' . $proprietaire->nom,
                'avatar'       => $proprietaire->avatar,
                'role'         => $proprietaire->role,
                'note_moyenne' => $proprietaire->note_moyenne,
                'nb_avis'      => (clone $stats)->count(),
            ],
            'stats' => [
                'note_moyenne'          => round((clone $stats)->avg('note') ?? 0, 1),
                'note_communication'    => round((clone $stats)->avg('note_communication') ?? 0, 1),
                'note_ponctualite'      => round((clone $stats)->avg('note_ponctualite') ?? 0, 1),
                'note_conformite'       => round((clone $stats)->avg('note_conformite') ?? 0, 1),
                'repartition'           => [
                    '5_etoiles' => (clone $stats)->where('note', 5)->count(),
                    '4_etoiles' => (clone $stats)->where('note', 4)->count(),
                    '3_etoiles' => (clone $stats)->where('note', 3)->count(),
                    '2_etoiles' => (clone $stats)->where('note', 2)->count(),
                    '1_etoile'  => (clone $stats)->where('note', 1)->count(),
                ],
            ],
            'avis'       => $avis->through(fn($a) => new AvisResource($a))->items(),
            'pagination' => [
                'total'        => $avis->total(),
                'per_page'     => $avis->perPage(),
                'current_page' => $avis->currentPage(),
                'last_page'    => $avis->lastPage(),
            ],
        ], 'Avis récupérés');
    }

    // ── GET /api/v1/admin/avis
    // Lister tous les avis (admin)
    public function adminIndex(Request $request): JsonResponse
    {
        $avis = AvisProprietaire::with(['auteur', 'proprietaire', 'annonce'])
            ->when(
                $request->filled('statut'),
                fn($q) => $q->where('statut', $request->statut)
            )
            ->when(
                $request->filled('proprietaire_id'),
                fn($q) => $q->where('proprietaire_id', $request->proprietaire_id)
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $avis->through(fn($a) => new AvisResource($a)),
            'Avis récupérés'
        );
    }

    // ── PATCH /api/v1/admin/avis/{id}/approuver
    // Approuver un avis (admin)
    public function approuver(int $id): JsonResponse
    {
        $avis = AvisProprietaire::find($id);

        if (!$avis) {
            return $this->notFound('Avis introuvable');
        }

        $avis->update(['statut' => 'approuve']);

        return $this->success(
            new AvisResource($avis->fresh(['auteur', 'annonce'])),
            'Avis approuvé avec succès'
        );
    }

    // ── PATCH /api/v1/admin/avis/{id}/rejeter
    // Rejeter un avis (admin)
    public function rejeter(int $id): JsonResponse
    {
        $avis = AvisProprietaire::find($id);

        if (!$avis) {
            return $this->notFound('Avis introuvable');
        }

        $avis->update(['statut' => 'rejete']);

        return $this->success(null, 'Avis rejeté');
    }

    // ── DELETE /api/v1/admin/avis/{id}
    // Supprimer un avis (admin)
    public function destroy(int $id): JsonResponse
    {
        $avis = AvisProprietaire::find($id);

        if (!$avis) {
            return $this->notFound('Avis introuvable');
        }

        $avis->delete();

        return $this->noContent('Avis supprimé');
    }
}