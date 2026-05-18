<?php
// app/Http/Controllers/Api/Auth/CompteController.php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\AvisProprietaire;
use App\Models\Conversation;
use App\Models\Favori;
use App\Models\Message;
use App\Models\Notification;
use App\Models\OtpVerification;
use App\Models\Signalement;
use App\Models\Visite;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CompteController extends Controller
{
    use ApiResponse;

    // ── DELETE /api/v1/auth/compte
    // Supprimer son compte (RGPD)
    public function supprimer(Request $request): JsonResponse
    {
        $request->validate([
            'password'  => ['required', 'string'],
            'confirmer' => ['required', 'in:SUPPRIMER'],
        ]);

        $user = auth()->user();

        // Vérifier le mot de passe
        if (!Hash::check($request->password, $user->password)) {
            return $this->error(
                'Mot de passe incorrect',
                400
            );
        }

        // ── Supprimer toutes les données liées

        // 1. Révoquer tous les tokens
        $user->tokens()->delete();

        // 2. Supprimer les photos des annonces
        $annonces = Annonce::where('user_id', $user->id)->get();
        foreach ($annonces as $annonce) {
            foreach ($annonce->photos as $photo) {
                $path = str_replace('/storage/', '', $photo->url);
                Storage::disk('public')->delete($path);
            }
            $annonce->photos()->delete();
        }

        // 3. Supprimer les annonces
        Annonce::where('user_id', $user->id)->forceDelete();

        // 4. Supprimer les favoris
        Favori::where('user_id', $user->id)->delete();

        // 5. Supprimer les visites
        Visite::where('locataire_id', $user->id)
              ->orWhere('proprietaire_id', $user->id)
              ->delete();

        // 6. Supprimer les messages et conversations
        Message::where('expediteur_id', $user->id)->forceDelete();
        Conversation::where('locataire_id', $user->id)
                    ->orWhere('proprietaire_id', $user->id)
                    ->delete();

        // 7. Supprimer les notifications
        Notification::where('user_id', $user->id)->delete();

        // 8. Supprimer les OTP
        OtpVerification::where('user_id', $user->id)->delete();

        // 9. Supprimer les avis donnés et reçus
        AvisProprietaire::where('auteur_id', $user->id)
                        ->orWhere('proprietaire_id', $user->id)
                        ->delete();

        // 10. Supprimer les signalements
        Signalement::where('user_id', $user->id)->delete();

        // 11. Supprimer l'avatar
        if ($user->avatar) {
            $path = str_replace('/storage/', '', $user->avatar);
            Storage::disk('public')->delete($path);
        }

        // 12. Supprimer le compte
        $user->forceDelete();

        return $this->success(
            null,
            'Votre compte et toutes vos données ont été supprimés définitivement.'
        );
    }

    // ── GET /api/v1/auth/compte/export
    // Exporter ses données (RGPD)
    public function exporter(): JsonResponse
    {
        $user = auth()->user()->load([
            'annonces.photos',
            'visitesEnvoyees.annonce',
            'visitesRecues.locataire',
            'favoris',
            'avisRecus',
            'avisDonnes',
        ]);

        return $this->success([
            'export_date' => now()->format('d/m/Y H:i'),
            'profil' => [
                'id'                => $user->id,
                'nom'               => $user->nom,
                'prenom'            => $user->prenom,
                'email'             => $user->email,
                'telephone'         => $user->telephone,
                'role'              => $user->role,
                'telephone_verifie' => $user->telephone_verifie,
                'created_at'        => $user->created_at?->format('d/m/Y'),
            ],
            'annonces' => $user->annonces->map(fn($a) => [
                'id'          => $a->id,
                'titre'       => $a->titre,
                'statut'      => $a->statut,
                'created_at'  => $a->created_at?->format('d/m/Y'),
            ]),
            'visites_envoyees' => $user->visitesEnvoyees->map(fn($v) => [
                'annonce'    => $v->annonce?->titre,
                'statut'     => $v->statut,
                'date'       => $v->date_souhaitee?->format('d/m/Y'),
            ]),
            'favoris'     => $user->favoris->count(),
            'avis_recus'  => $user->avisRecus->count(),
            'avis_donnes' => $user->avisDonnes->count(),
        ], 'Export de vos données personnelles');
    }
// ── POST /api/v1/auth/fcm-token
    public function storeFcmToken(Request $request)
    {
        $request->validate(['fcm_token' => 'required|string']);

        $user = auth()->user();
        $user->update(['fcm_token' => $request->fcm_token]);

        return response()->json(['success' => true, 'message' => 'Token FCM enregistré']);
    }
}
