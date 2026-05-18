<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AbonnementExpireMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $abonnement;

    public function __construct($user, $abonnement)
    {
        $this->user = $user;
        $this->abonnement = $abonnement;
    }

    public function build()
    {
        return $this->subject('Votre abonnement expire bientôt - Louwass')
            ->html($this->generateHtml());
    }

    private function generateHtml()
    {
        $plan = $this->abonnement->plan;
        $fin = $this->abonnement->fin->format('d/m/Y');
        return "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;'>
            <div style='background:#1B2F6E;padding:20px;text-align:center;border-radius:12px 12px 0 0;'>
                <h1 style='color:white;margin:0;font-size:24px;'>Louwass</h1>
            </div>
            <div style='padding:30px;background:#f9fafb;'>
                <h2 style='color:#D4A017;'>⚠️ Abonnement bientôt expiré</h2>
                <p>Bonjour {$this->user->prenom},</p>
                <p>Votre abonnement <strong>{$plan->nom}</strong> expire le <strong>{$fin}</strong>.</p>
                <p>Renouvelez-le pour continuer à profiter de tous les avantages :</p>
                <div style='background:white;border-radius:12px;padding:20px;margin:20px 0;border:1px solid #e5e7eb;'>
                    <p style='margin:5px 0;'>✅ {$plan->max_annonces} annonces actives</p>
                    <p style='margin:5px 0;'>✅ {$plan->max_photos} photos par annonce</p>
                    <p style='margin:5px 0;'>✅ Statistiques avancées</p>
                    <p style='margin:5px 0;'>✅ Priorité dans la recherche</p>
                </div>
                <a href='https://www.louwass.com/tarifs' style='display:inline-block;background:#D4A017;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;margin-top:10px;'>Renouveler mon abonnement</a>
            </div>
            <div style='padding:15px;text-align:center;color:#9ca3af;font-size:12px;'>
                © Louwass - Immobilier au Sénégal
            </div>
        </div>";
    }
}
