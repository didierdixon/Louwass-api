<?php
// app/Http/Controllers/Api/Auth/OtpController.php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\OtpVerification;
use App\Services\OtpService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OtpController extends Controller
{
    use ApiResponse;

    // ── POST /api/v1/auth/otp/envoyer
    // Envoyer un OTP par SMS
    public function envoyer(Request $request): JsonResponse
    {
        $user = auth()->user();

        // Vérifier que l'user a un téléphone
        if (!$user->telephone) {
            return $this->error(
                'Aucun numéro de téléphone associé à ce compte',
                400
            );
        }

        // Vérifier si déjà vérifié
        if ($user->telephone_verifie) {
            return $this->error(
                'Votre numéro de téléphone est déjà vérifié',
                400
            );
        }

        // Limiter les envois — 1 OTP toutes les 2 minutes
        $dernierOtp = OtpVerification::where('user_id', $user->id)
                                     ->where('utilise', false)
                                     ->latest()
                                     ->first();

        if ($dernierOtp && $dernierOtp->created_at->diffInMinutes(now()) < 2) {
            $attente = 2 - $dernierOtp->created_at->diffInMinutes(now());
            return $this->error(
                "Veuillez attendre {$attente} minute(s) avant de renvoyer un code.",
                429
            );
        }

        $resultat = OtpService::envoyer($user);

        if (!$resultat['envoye']) {
            return $this->error(
                'Impossible d\'envoyer le SMS. Vérifiez votre numéro de téléphone.',
                503
            );
        }

        return $this->success([
            'telephone'   => $resultat['telephone'],
            'expire_dans' => $resultat['expire_dans'],
        ], 'Code OTP envoyé par SMS');
    }

    // ── POST /api/v1/auth/otp/verifier
    // Vérifier le code OTP
    public function verifier(Request $request): JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = auth()->user();

        if ($user->telephone_verifie) {
            return $this->error(
                'Votre numéro est déjà vérifié',
                400
            );
        }

        $valide = OtpService::verifier($user, $request->code);

        if (!$valide) {
            // Vérifier si expiré ou incorrect
            $otp = OtpVerification::where('user_id', $user->id)
                                  ->where('code', $request->code)
                                  ->latest()
                                  ->first();

            if ($otp && $otp->estExpire()) {
                return $this->error('Ce code OTP a expiré. Demandez un nouveau code.', 400);
            }

            return $this->error('Code OTP incorrect.', 400);
        }

        return $this->success([
            'telephone_verifie' => true,
            'user' => [
                'id'                => $user->id,
                'telephone'         => $user->telephone,
                'telephone_verifie' => true,
            ],
        ], 'Numéro de téléphone vérifié avec succès');
    }

    // ── POST /api/v1/auth/otp/renvoyer
    // Renvoyer un nouveau code OTP
    public function renvoyer(Request $request): JsonResponse
    {
        $user = auth()->user();

        if (!$user->telephone) {
            return $this->error('Aucun numéro de téléphone associé', 400);
        }

        if ($user->telephone_verifie) {
            return $this->error('Votre numéro est déjà vérifié', 400);
        }

        // Invalider les anciens OTP
        OtpVerification::where('user_id', $user->id)
                       ->where('utilise', false)
                       ->update(['utilise' => true]);

        $resultat = OtpService::envoyer($user);

        if (!$resultat['envoye']) {
            return $this->error('Impossible d\'envoyer le SMS.', 503);
        }

        return $this->success([
            'telephone'   => $resultat['telephone'],
            'expire_dans' => $resultat['expire_dans'],
        ], 'Nouveau code OTP envoyé');
    }

    // ── PUT /api/v1/auth/telephone
    // Modifier son numéro de téléphone
    public function updateTelephone(Request $request): JsonResponse
    {
        $request->validate([
            'telephone' => [
                'required',
                'string',
                'unique:users,telephone,' . auth()->id(),
            ],
        ]);

        $user = auth()->user();

        // Remettre telephone_verifie à false
        $user->update([
            'telephone'         => $request->telephone,
            'telephone_verifie' => false,
        ]);

        // Invalider les anciens OTP
        OtpVerification::where('user_id', $user->id)
                       ->where('utilise', false)
                       ->update(['utilise' => true]);

        return $this->success([
            'telephone'         => $user->telephone,
            'telephone_verifie' => false,
        ], 'Numéro mis à jour. Veuillez le vérifier.');
    }
}