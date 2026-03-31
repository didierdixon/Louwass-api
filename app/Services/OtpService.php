<?php
// app/Services/OtpService.php

namespace App\Services;

use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class OtpService
{
    // ── Générer et envoyer un OTP
    public static function envoyer(User $user): array
    {
        // Supprimer les anciens OTP non utilisés
        OtpVerification::where('user_id', $user->id)
                       ->where('utilise', false)
                       ->delete();

        // Générer un code à 6 chiffres
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Sauvegarder en base
        OtpVerification::create([
            'user_id'   => $user->id,
            'telephone' => $user->telephone,
            'code'      => $code,
            'utilise'   => false,
            'expire_le' => now()->addMinutes(10), // Expire dans 10 minutes
        ]);

        // Envoyer le SMS
        $envoye = self::envoyerSms($user->telephone, $code);

        return [
            'envoye'    => $envoye,
            'telephone' => self::masquerTelephone($user->telephone),
            'expire_dans' => '10 minutes',
        ];
    }

    // ── Vérifier un OTP
    public static function verifier(User $user, string $code): bool
    {
        $otp = OtpVerification::where('user_id', $user->id)
                              ->where('code', $code)
                              ->where('utilise', false)
                              ->latest()
                              ->first();

        if (!$otp || $otp->estExpire()) {
            return false;
        }

        // Marquer comme utilisé
        $otp->update(['utilise' => true]);

        // Marquer le téléphone comme vérifié
        $user->update(['telephone_verifie' => true]);

        return true;
    }

    // ── Envoyer le SMS via AfricasTalking
    private static function envoyerSms(string $telephone, string $code): bool
{
    // ── MODE TEST — afficher dans les logs
    Log::info("OTP TEST", [
        'telephone' => $telephone,
        'code'      => $code,
        'message'   => "Code de vérification : {$code}"
    ]);

    return true; // ← Simuler l'envoi réussi
}

    // ── Masquer le numéro de téléphone (ex: +221 77****567)
    private static function masquerTelephone(string $telephone): string
    {
        $longueur = strlen($telephone);
        return substr($telephone, 0, 7) . '****' . substr($telephone, -3);
    }
}