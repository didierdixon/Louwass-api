<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    use ApiResponse;

    // ── PUT /api/v1/auth/password
    public function change(ChangePasswordRequest $request): JsonResponse
    {
        $user = auth()->user();

        if (!Hash::check($request->ancien_password, $user->password)) {
            return $this->error('L\'ancien mot de passe est incorrect', 400);
        }

        if (Hash::check($request->nouveau_password, $user->password)) {
            return $this->error('Le nouveau mot de passe doit être différent de l\'ancien', 400);
        }

        $user->update(['password' => $request->nouveau_password]);
        $user->tokens()->delete();
        $nouveauToken = $user->createToken('louwass-token')->plainTextToken;

        return $this->success(['token' => $nouveauToken], 'Mot de passe modifié avec succès.');
    }

    // ── POST /api/v1/auth/password/forgot
    public function forgot(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            // Ne pas révéler si l'email existe ou non
            return $this->success(null, 'Si un compte existe avec cet email, un code de réinitialisation a été envoyé.');
        }

        // Limiter les envois — 1 toutes les 2 minutes
        $cacheKey = 'password_reset_' . $user->id;
        if (Cache::has($cacheKey)) {
            return $this->error('Veuillez patienter 2 minutes avant de demander un nouveau code.', 429);
        }

        // Générer un code à 6 chiffres
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Stocker le code (expire dans 15 minutes)
        Cache::put($cacheKey, [
            'code' => $code,
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(15),
        ], now()->addMinutes(15));

        // Envoyer par email
        try {
            Mail::raw(
                "Bonjour {$user->prenom},\n\nVotre code de réinitialisation de mot de passe est : {$code}\n\nCe code expire dans 15 minutes.\n\nSi vous n'avez pas demandé cette réinitialisation, ignorez ce message.\n\nL'équipe Louwass",
                function ($message) use ($user) {
                    $message->to($user->email)
                            ->subject('Louwass — Réinitialisation de mot de passe');
                }
            );
        } catch (\Exception $e) {
            \Log::error('Email reset error: ' . $e->getMessage());
            return $this->error('Erreur lors de l\'envoi de l\'email.', 500);
        }

        return $this->success(null, 'Si un compte existe avec cet email, un code de réinitialisation a été envoyé.');
    }

    // ── POST /api/v1/auth/password/reset
    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return $this->error('Code invalide ou expiré.', 400);
        }

        $cacheKey = 'password_reset_' . $user->id;
        $cached = Cache::get($cacheKey);

        if (!$cached || $cached['code'] !== $request->code) {
            return $this->error('Code invalide ou expiré.', 400);
        }

        if (now()->greaterThan($cached['expires_at'])) {
            Cache::forget($cacheKey);
            return $this->error('Le code a expiré. Demandez un nouveau code.', 400);
        }

        // Réinitialiser le mot de passe
        $user->update(['password' => Hash::make($request->password)]);
        $user->tokens()->delete();
        Cache::forget($cacheKey);

        // Créer un nouveau token
        $token = $user->createToken('louwass-token')->plainTextToken;

        return $this->success([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'nom' => $user->nom,
                'prenom' => $user->prenom,
                'email' => $user->email,
                'role' => $user->role,
                'avatar' => $user->avatar,
                'telephone' => $user->telephone,
                'kyc_verifie' => $user->kyc_verifie,
                'email_verifie' => $user->email_verifie,
                'telephone_verifie' => $user->telephone_verifie,
                'created_at' => $user->created_at?->format('d/m/Y'),
            ],
        ], 'Mot de passe réinitialisé avec succès.');
    }
}
