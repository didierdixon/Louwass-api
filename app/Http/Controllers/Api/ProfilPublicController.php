<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Annonce;
use Illuminate\Http\JsonResponse;

class ProfilPublicController extends Controller
{
    public function show(string $id): JsonResponse
    {
        $user = User::find($id);

        if (!$user || !in_array($user->role, ['proprietaire', 'agence'])) {
            return response()->json([
                'success' => false,
                'message' => 'Profil introuvable',
            ], 404);
        }

        $annoncesCount = Annonce::where('user_id', $user->id)
            ->where('statut', 'actif')
            ->count();

        $abonnement = $user->abonnementActif;
        $plan = $user->getPlanActif();

        $data = [
            'id' => $user->id,
            'nom' => $user->role === 'agence' ? $user->nom : $user->prenom . ' ' . $user->nom,
            'avatar' => $user->avatar,
            'role' => $user->role,
            'kyc_verifie' => $user->kyc_verifie,
            'membre_depuis' => $user->created_at?->format('d/m/Y'),
            'nb_annonces' => $annoncesCount,
            'badge_pro' => $plan->badge_pro ?? false,
            'badge_agence' => $plan->badge_agence ?? false,
        ];

        // Infos supplémentaires pour les agences
        if ($user->role === 'agence') {
            $data['ville_agence'] = $user->ville_agence;
            $data['adresse_agence'] = $user->adresse_agence;
            $data['site_web'] = $user->site_web;
            $data['description_agence'] = $user->description_agence;
            $data['telephone'] = $user->telephone;
            $data['email'] = $user->email;
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
