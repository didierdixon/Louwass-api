<?php
// app/Http/Controllers/Api/Auth/AuthController.php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Services\EmailService;


/**
 * @group Auth & Compte
 *
 * Gestion de l'authentification et du compte utilisateur
 */
class AuthController extends Controller
{
        /**
     * Inscription
     *
     * Créer un nouveau compte utilisateur
     *
     * @unauthenticated
     * @bodyParam nom string required Nom de famille. Example: Diallo
     * @bodyParam prenom string required Prénom. Example: Moussa
     * @bodyParam email string required Email. Example: moussa@gmail.com
     * @bodyParam telephone string required Téléphone. Example: +221771234567
     * @bodyParam password string required Mot de passe (min 8 caractères). Example: password123
     * @bodyParam password_confirmation string required Confirmation mot de passe. Example: password123
     * @bodyParam role string required Rôle. Example: locataire
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Inscription réussie",
     *   "data": {
     *     "token": "1|xxxxxxxxxxxxxxxx",
     *     "user": { "id": 1, "nom": "Diallo", "prenom": "Moussa" }
     *   }
     * }
     * @response 422 { "success": false, "message": "Données invalides" }
     */
    use ApiResponse;

    // ── POST /api/v1/auth/register
    public function register(RegisterRequest $request): JsonResponse
    {

       $user = User::create([
    'nom'       => $request->nom,
    'prenom'    => $request->prenom,
    'email'     => $request->email,
    'telephone' => $request->telephone,
    'password'  => $request->password,
    'role'      => $request->role,
    'whatsapp'  => $request->whatsapp ?? $request->telephone,
]);

// Si agence, créer l'entrée dans la table agences
if ($request->role === 'agence') {
    \App\Models\Agence::create([
        'user_id'     => $user->id,
        'nom'         => $request->nom,
        'slug'        => \Illuminate\Support\Str::slug($request->nom),
        'telephone'   => $request->telephone,
        'whatsapp'    => $request->whatsapp ?? $request->telephone,
        'email'       => $request->email,
        'adresse'     => $request->adresse_agence ?? null,
        'ville'       => $request->ville_agence ?? 'Dakar',
        'description' => $request->description_agence ?? null,
        'site_web'    => $request->site_web ?? null,
    ]);
}

$token = $user->createToken('louwass-token')->plainTextToken;

// Envoi du mail de bienvenue
EmailService::bienvenue($user);

return $this->created([
    'user'  => new UserResource($user),
    'token' => $token,
], 'Compte créé avec succès');
    }
        /**
     * Connexion
     *
     * Se connecter avec email ou téléphone
     *
     * @unauthenticated
     * @bodyParam identifiant string required Email ou téléphone. Example: moussa@gmail.com
     * @bodyParam password string required Mot de passe. Example: password123
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Connexion réussie",
     *   "data": { "token": "1|xxxxxxxxxxxxxxxx" }
     * }
     * @response 401 { "success": false, "message": "Identifiants incorrects" }
     */

    // ── POST /api/v1/auth/login
    public function login(LoginRequest $request): JsonResponse
    {
        $identifiant = $request->identifiant;

        // Détecter si c'est un email ou un téléphone
        $champ = filter_var($identifiant, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'telephone';

        $user = User::where($champ, $identifiant)->first();

        // Vérifier user + mot de passe
        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->unauthorized('Identifiant ou mot de passe incorrect');
        }

        // Vérifier si le compte est actif
        if (!$user->actif) {
            return $this->forbidden('Votre compte a été suspendu');
        }

        // Révoquer les anciens tokens et créer un nouveau
        $user->tokens()->delete();
        $token = $user->createToken('louwass-token')->plainTextToken;

        return $this->success([
            'user'  => new UserResource($user),
            'token' => $token,
        ], 'Connexion réussie');
    }
        /**
     * Déconnexion
     *
     * Révoquer le token actuel
     *
     * @response 200 { "success": true, "message": "Déconnexion réussie" }
     */

    // ── POST /api/v1/auth/logout
    public function logout(): JsonResponse
    {
        auth()->user()->currentAccessToken()->delete();
        return $this->noContent('Déconnecté avec succès');
    }
        /**
     * Profil connecté
     *
     * Récupérer le profil de l'utilisateur connecté
     *
     * @response 200 {
     *   "success": true,
     *   "data": { "id": 1, "nom": "Diallo", "email": "moussa@gmail.com" }
     * }
     */

    // ── GET /api/v1/auth/me
    public function me(): JsonResponse
    {
        return $this->success(
            new UserResource(auth()->user()),
            'Profil récupéré'
        );
    }
}
