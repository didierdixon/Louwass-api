<?php
// app/Http/Controllers/Api/Admin/AdminUserController.php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    use ApiResponse;

    // ── GET /api/v1/admin/users
    // Lister tous les utilisateurs
    public function index(Request $request): JsonResponse
    {
        $users = User::withTrashed()
            ->when(
                $request->role,
                fn($q) => $q->where('role', $request->role)
            )
            ->when(
                $request->filled('q'),
                fn($q) => $q->where('nom', 'like', '%' . $request->q . '%')
                            ->orWhere('prenom', 'like', '%' . $request->q . '%')
                            ->orWhere('email', 'like', '%' . $request->q . '%')
                            ->orWhere('telephone', 'like', '%' . $request->q . '%')
            )
            ->when(
                $request->filled('actif'),
                fn($q) => $q->where('actif', $request->boolean('actif'))
            )
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 20);

        return $this->paginated(
            $users->through(fn($u) => new UserResource($u)),
            'Utilisateurs récupérés'
        );
    }

    // ── GET /api/v1/admin/users/{id}
    // Détail d'un utilisateur
    public function show(int $id): JsonResponse
    {
        $user = User::withTrashed()
                    ->with(['annonces', 'visitesEnvoyees', 'visitesRecues'])
                    ->find($id);

        if (!$user) {
            return $this->notFound('Utilisateur introuvable');
        }

        return $this->success([
            'user'    => new UserResource($user),
            'stats'   => [
                'nb_annonces'        => $user->annonces()->count(),
                'nb_visites_envoyees'=> $user->visitesEnvoyees()->count(),
                'nb_visites_recues'  => $user->visitesRecues()->count(),
                'nb_favoris'         => $user->favoris()->count(),
            ],
        ], 'Utilisateur récupéré');
    }

    // ── PATCH /api/v1/admin/users/{id}/ban
    // Bannir un utilisateur
    public function ban(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'motif' => ['nullable', 'string', 'max:300'],
        ]);

        $user = User::find($id);

        if (!$user) {
            return $this->notFound('Utilisateur introuvable');
        }

        // Empêcher de bannir un admin
        if ($user->role === 'admin') {
            return $this->forbidden('Impossible de bannir un administrateur');
        }

        $user->update(['actif' => false]);

        // Suspendre toutes ses annonces
        $user->annonces()->update(['statut' => 'suspendu']);

        return $this->success(null, 'Utilisateur banni avec succès');
    }

    // ── PATCH /api/v1/admin/users/{id}/unban
    // Débannir un utilisateur
    public function unban(int $id): JsonResponse
    {
        $user = User::find($id);

        if (!$user) {
            return $this->notFound('Utilisateur introuvable');
        }

        $user->update(['actif' => true]);

        return $this->success(null, 'Utilisateur débanni avec succès');
    }

    // ── DELETE /api/v1/admin/users/{id}
    // Supprimer un compte
    public function destroy(int $id): JsonResponse
    {
        $user = User::find($id);

        if (!$user) {
            return $this->notFound('Utilisateur introuvable');
        }

        if ($user->role === 'admin') {
            return $this->forbidden('Impossible de supprimer un administrateur');
        }

        $user->delete();

        return $this->noContent('Utilisateur supprimé');
    }

    // ── PATCH /api/v1/admin/users/{id}/role
    // Changer le rôle d'un utilisateur
    public function changerRole(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'role' => ['required', 'in:locataire,proprietaire,agence,admin'],
        ]);

        $user = User::find($id);

        if (!$user) {
            return $this->notFound('Utilisateur introuvable');
        }

        $user->update(['role' => $request->role]);

        return $this->success(
            new UserResource($user->fresh()),
            'Rôle mis à jour avec succès'
        );
    }
}