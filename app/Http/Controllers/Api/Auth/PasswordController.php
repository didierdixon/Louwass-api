<?php
// app/Http/Controllers/Api/Auth/PasswordController.php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PasswordController extends Controller
{
    use ApiResponse;

    // ── PUT /api/v1/auth/password
    // Changer son mot de passe
    public function change(ChangePasswordRequest $request): JsonResponse
    {
        $user = auth()->user();

        // Vérifier l'ancien mot de passe
        if (!Hash::check($request->ancien_password, $user->password)) {
            return $this->error(
                'L\'ancien mot de passe est incorrect',
                400
            );
        }

        // Vérifier que le nouveau est différent de l'ancien
        if (Hash::check($request->nouveau_password, $user->password)) {
            return $this->error(
                'Le nouveau mot de passe doit être différent de l\'ancien',
                400
            );
        }

        // Mettre à jour le mot de passe
        $user->update([
            'password' => $request->nouveau_password,
        ]);

        // Révoquer tous les anciens tokens → forcer reconnexion
        $user->tokens()->delete();

        // Créer un nouveau token
        $nouveauToken = $user->createToken('louwass-token')->plainTextToken;

        return $this->success([
            'token' => $nouveauToken,
        ], 'Mot de passe modifié avec succès. Veuillez vous reconnecter.');
    }
}