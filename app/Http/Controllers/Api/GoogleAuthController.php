<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    // ── Rediriger vers Google
    public function redirect()
    {
        $url = Socialite::driver('google')
            ->stateless()
            ->redirect()
            ->getTargetUrl();

        return response()->json([
            'success' => true,
            'data' => ['url' => $url],
        ]);
    }

    // ── Callback après authentification Google
    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')
                ->stateless()
                ->user();

            // Chercher un utilisateur existant par email
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // Utilisateur existant — connexion
                if (!$user->google_id) {
                    $user->update([
                        'google_id' => $googleUser->getId(),
                        'avatar' => $user->avatar ?? $googleUser->getAvatar(),
                        'email_verifie' => true,
                    ]);
                }
            } else {
                // Nouvel utilisateur — inscription
                $nameParts = explode(' ', $googleUser->getName(), 2);
                $prenom = $nameParts[0] ?? '';
                $nom = $nameParts[1] ?? '';

                $user = User::create([
                    'prenom' => $prenom,
                    'nom' => $nom,
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'password' => Hash::make(Str::random(24)),
                    'role' => 'locataire',
                    'email_verifie' => true,
                    'telephone' => '',
                ]);
            }

            // Créer un token
            $token = $user->createToken('google-auth')->plainTextToken;

            // Rediriger vers le frontend avec le token
            $frontendUrl = 'https://www.louwass.com/connexion/google-callback';
            return redirect("{$frontendUrl}?token={$token}&user=" . urlencode(json_encode([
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
            ])));

        } catch (\Exception $e) {
            \Log::error('Google auth error: ' . $e->getMessage());
            return redirect('https://www.louwass.com/connexion?error=google_auth_failed');
        }
    }
// ── Auth Google Mobile
    public function mobileCallback(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'google_id' => 'required|string',
            'nom' => 'nullable|string',
            'avatar' => 'nullable|string',
        ]);

        try {
            $user = User::where('email', $request->email)->first();

            if ($user) {
                if (!$user->google_id) {
                    $user->update([
                        'google_id' => $request->google_id,
                        'avatar' => $user->avatar ?? $request->avatar,
                        'email_verifie' => true,
                    ]);
                }
            } else {
                $nameParts = explode(' ', $request->nom ?? '', 2);
                $prenom = $nameParts[0] ?? '';
                $nom = $nameParts[1] ?? '';

                $user = User::create([
                    'prenom' => $prenom,
                    'nom' => $nom,
                    'email' => $request->email,
                    'google_id' => $request->google_id,
                    'avatar' => $request->avatar,
                    'password' => \Hash::make(\Str::random(24)),
                    'role' => 'locataire',
                    'email_verifie' => true,
                    'telephone' => '',
                ]);
            }

            $token = $user->createToken('google-mobile')->plainTextToken;

            return response()->json([
                'success' => true,
                'data' => [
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
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Google mobile auth error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur d\'authentification Google',
            ], 500);
        }
    }
}
