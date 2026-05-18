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

// ── GET /api/v1/admin/admins
    // Lister les administrateurs
    public function admins(): JsonResponse
    {
        $admins = User::whereIn('role', ['admin', 'super_admin'])
            ->where('actif', true)
            ->get(['id', 'nom', 'prenom', 'email', 'telephone', 'role', 'permissions', 'created_at']);

        return $this->success($admins, 'Liste des administrateurs');
    }

    // ── POST /api/v1/admin/admins
    // Créer un nouvel admin
    public function createAdmin(Request $request): JsonResponse
    {
        if (auth()->user()->role !== 'super_admin') {
            return $this->forbidden('Seul le super admin peut créer des administrateurs');
        }

        $request->validate([
            'nom'           => ['required', 'string', 'max:100'],
            'prenom'        => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email', 'unique:users,email'],
            'telephone'   => ['required', 'string', 'max:20', 'unique:users,telephone'],
            'password'      => ['required', 'string', 'min:8'],
            'permissions'   => ['required', 'array'],
            'permissions.*' => ['in:valider_annonces,gerer_utilisateurs,gerer_kyc,gerer_signalements,gerer_sponsoring,gerer_contacts,voir_stats,gerer_avis'],
        ]);

        $admin = User::create([
            'nom'         => $request->nom,
            'prenom'      => $request->prenom,
            'email'       => $request->email,
            'telephone'   => $request->telephone,
            'password'    => $request->password,
            'role'        => 'admin',
            'permissions' => $request->permissions,
            'actif'       => true,
        ]);

        return $this->created([
            'id'          => $admin->id,
            'nom'         => $admin->nom,
            'prenom'      => $admin->prenom,
            'email'       => $admin->email,
            'role'        => $admin->role,
            'permissions' => $admin->permissions,
        ], 'Administrateur créé avec succès');
    }

    // ── PUT /api/v1/admin/admins/{id}/permissions
    // Modifier les permissions d'un admin
    public function updatePermissions(Request $request, int $id): JsonResponse
    {
        if (auth()->user()->role !== 'super_admin') {
            return $this->forbidden('Seul le super admin peut modifier les permissions');
        }

        $admin = User::find($id);
        if (!$admin || $admin->role !== 'admin') {
            return $this->notFound('Administrateur introuvable');
        }

        $request->validate([
            'permissions'   => ['required', 'array'],
            'permissions.*' => ['in:valider_annonces,gerer_utilisateurs,gerer_kyc,gerer_signalements,gerer_sponsoring,gerer_contacts,voir_stats,gerer_avis'],
        ]);

        $admin->update(['permissions' => $request->permissions]);

        return $this->success([
            'id'          => $admin->id,
            'nom'         => $admin->prenom . ' ' . $admin->nom,
            'permissions' => $admin->permissions,
        ], 'Permissions mises à jour');
    }

    // ── DELETE /api/v1/admin/admins/{id}
    // Révoquer un admin
    public function revokeAdmin(int $id): JsonResponse
    {
        if (auth()->user()->role !== 'super_admin') {
            return $this->forbidden('Seul le super admin peut révoquer un administrateur');
        }

        $admin = User::find($id);
        if (!$admin || $admin->role === 'super_admin') {
            return $this->error('Impossible de révoquer ce compte', 400);
        }

        $admin->update(['role' => 'locataire', 'permissions' => null]);

        return $this->success(null, 'Administrateur révoqué');
    }
}
