<?php

namespace App\Console\Commands;

use App\Models\Abonnement;
use App\Mail\AbonnementExpireMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class VerifierAbonnements extends Command
{
    protected $signature = 'abonnements:verifier';
    protected $description = 'Vérifie les abonnements qui expirent bientôt et envoie des rappels';

    public function handle()
    {
        // Abonnements qui expirent dans 7 jours
        $abonnements = Abonnement::whereIn('statut', ['actif', 'essai'])
            ->whereDate('fin', Carbon::today()->addDays(7))
            ->with(['user', 'plan'])
            ->get();

        foreach ($abonnements as $abo) {
            try {
                Mail::to($abo->user->email)->send(new AbonnementExpireMail($abo->user, $abo));
                $this->info("Rappel envoyé à {$abo->user->email}");
            } catch (\Exception $e) {
                $this->error("Erreur pour {$abo->user->email}: {$e->getMessage()}");
            }
        }

        // Expirer les abonnements dépassés
        $expires = Abonnement::whereIn('statut', ['actif', 'essai'])
            ->whereDate('fin', '<', Carbon::today())
            ->update(['statut' => 'expire']);

        $this->info("Rappels envoyés: {$abonnements->count()}, Expirés: {$expires}");
    }
}
