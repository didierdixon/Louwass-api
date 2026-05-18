<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AlerteAnnonceMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $annonce;
    public $alerte;

    public function __construct($user, $annonce, $alerte)
    {
        $this->user = $user;
        $this->annonce = $annonce;
        $this->alerte = $alerte;
    }

    public function build()
    {
        return $this->subject('Nouvelle annonce correspondant à votre alerte - Louwass')
            ->html($this->generateHtml());
    }

    private function generateHtml()
    {
        $a = $this->annonce;
        $prix = number_format($a->prix, 0, ',', ' ');
        $transaction = $a->transaction === 'location' ? 'Location' : ($a->transaction === 'courte_duree' ? 'Courte durée' : 'Vente');

        return "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;'>
            <div style='background:#1B2F6E;padding:20px;text-align:center;border-radius:12px 12px 0 0;'>
                <h1 style='color:white;margin:0;font-size:24px;'>Louwass</h1>
            </div>
            <div style='padding:30px;background:#f9fafb;'>
                <h2 style='color:#1B2F6E;'>🔔 Nouvelle annonce pour vous !</h2>
                <p>Bonjour {$this->user->prenom},</p>
                <p>Une nouvelle annonce correspond à votre alerte <strong>\"{$this->alerte->nom}\"</strong> :</p>
                <div style='background:white;border-radius:12px;padding:20px;margin:20px 0;border:1px solid #e5e7eb;'>
                    <h3 style='margin:0 0 10px 0;color:#1B2F6E;'>{$a->titre}</h3>
                    <p style='margin:5px 0;'><strong>Type :</strong> {$a->type} — {$transaction}</p>
                    <p style='margin:5px 0;'><strong>Prix :</strong> {$prix} FCFA</p>
                    <p style='margin:5px 0;'><strong>Ville :</strong> {$a->ville}</p>
                    " . ($a->chambres ? "<p style='margin:5px 0;'><strong>Chambres :</strong> {$a->chambres}</p>" : "") . "
                </div>
                <a href='https://www.louwass.com/annonces/{$a->id}' style='display:inline-block;background:#D4A017;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;margin-top:10px;'>Voir l'annonce</a>
                <p style='margin-top:20px;color:#9ca3af;font-size:12px;'>
                    Pour gérer vos alertes, rendez-vous dans votre tableau de bord.
                </p>
            </div>
            <div style='padding:15px;text-align:center;color:#9ca3af;font-size:12px;'>
                © Louwass - Immobilier au Sénégal
            </div>
        </div>";
    }
}
