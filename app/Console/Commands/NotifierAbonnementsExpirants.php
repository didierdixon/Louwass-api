<?php

namespace App\Console\Commands;

use App\Models\Abonnement;
use App\Services\FirebaseNotificationService;
use Illuminate\Console\Command;
use Carbon\Carbon;

class NotifierAbonnementsExpirants extends Command
{
    protected $signature = 'abonnements:notifier-expiration';
    protected $description = 'Notifier les utilisateurs dont l\'abonnement expire bientôt';

    public function handle()
    {
        $firebase = new FirebaseNotificationService();

        // Abonnements expirant dans 3 jours
        $dans3jours = Carbon::now()->addDays(3)->toDateString();
        $abonnements3j = Abonnement::whereDate('fin', $dans3jours)
            ->where('statut', 'actif')
            ->with(['user', 'plan'])
            ->get();

        foreach ($abonnements3j as $abo) {
            if ($abo->user && $abo->user->fcm_token) {
                $firebase->sendToUser(
                    $abo->user->fcm_token,
                    '⏰ Abonnement bientôt expiré',
                    'Votre abonnement ' . ($abo->plan->nom ?? '') . ' expire dans 3 jours. Renouvelez-le pour continuer à publier.',
                    ['type' => 'abonnement_expiration', 'jours_restants' => '3']
                );
                $this->info("Notifié (3j): {$abo->user->nom}");
            }
        }

        // Abonnements expirant dans 1 jour
        $demain = Carbon::now()->addDay()->toDateString();
        $abonnements1j = Abonnement::whereDate('fin', $demain)
            ->where('statut', 'actif')
            ->with(['user', 'plan'])
            ->get();

        foreach ($abonnements1j as $abo) {
            if ($abo->user && $abo->user->fcm_token) {
                $firebase->sendToUser(
                    $abo->user->fcm_token,
                    '🚨 Dernier jour d\'abonnement',
                    'Votre abonnement ' . ($abo->plan->nom ?? '') . ' expire demain ! Renouvelez maintenant.',
                    ['type' => 'abonnement_expiration', 'jours_restants' => '1']
                );
                $this->info("Notifié (1j): {$abo->user->nom}");
            }
        }

        // Abonnements expirés aujourd'hui
        $aujourdhui = Carbon::now()->toDateString();
        $abonnementsExpires = Abonnement::whereDate('fin', $aujourdhui)
            ->where('statut', 'actif')
            ->with(['user', 'plan'])
            ->get();

        foreach ($abonnementsExpires as $abo) {
            if ($abo->user && $abo->user->fcm_token) {
                $firebase->sendToUser(
                    $abo->user->fcm_token,
                    '❌ Abonnement expiré',
                    'Votre abonnement ' . ($abo->plan->nom ?? '') . ' a expiré. Renouvelez-le pour continuer à publier.',
                    ['type' => 'abonnement_expire']
                );
                $this->info("Notifié (expiré): {$abo->user->nom}");
            }
        }

        $total = $abonnements3j->count() + $abonnements1j->count() + $abonnementsExpires->count();
        $this->info("Total notifications envoyées: $total");
    }
}
