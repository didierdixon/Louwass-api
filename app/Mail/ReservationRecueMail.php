<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReservationRecueMail extends Mailable
{
    use Queueable, SerializesModels;

    public $reservation;
    public $proprietaire;

    public function __construct($reservation, $proprietaire)
    {
        $this->reservation = $reservation;
        $this->proprietaire = $proprietaire;
    }

    public function build()
    {
        return $this->subject('Nouvelle demande de réservation - Louwass')
            ->html($this->generateHtml());
    }

    private function generateHtml()
    {
        $r = $this->reservation;
        $annonce = $r->annonce;
        $client = $r->user;
        return "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;'>
            <div style='background:#1B2F6E;padding:20px;text-align:center;border-radius:12px 12px 0 0;'>
                <h1 style='color:white;margin:0;font-size:24px;'>Louwass</h1>
            </div>
            <div style='padding:30px;background:#f9fafb;'>
                <h2 style='color:#1B2F6E;'>Nouvelle réservation !</h2>
                <p>Bonjour {$this->proprietaire->prenom},</p>
                <p><strong>{$client->prenom} {$client->nom}</strong> souhaite réserver votre bien <strong>\"{$annonce->titre}\"</strong>.</p>
                <div style='background:white;border-radius:12px;padding:20px;margin:20px 0;border:1px solid #e5e7eb;'>
                    <p style='margin:5px 0;'><strong>Arrivée :</strong> {$r->date_arrivee->format('d/m/Y')}</p>
                    <p style='margin:5px 0;'><strong>Départ :</strong> {$r->date_depart->format('d/m/Y')}</p>
                    <p style='margin:5px 0;'><strong>Nuits :</strong> {$r->nb_nuits}</p>
                    <p style='margin:5px 0;'><strong>Voyageurs :</strong> {$r->nb_voyageurs}</p>
                    <p style='margin:5px 0;font-size:18px;color:#1B2F6E;'><strong>Total : " . number_format($r->prix_total, 0, ',', ' ') . " FCFA</strong></p>
                </div>
                " . ($r->message ? "<p style='background:#f0f9ff;padding:15px;border-radius:8px;'><em>\"{$r->message}\"</em></p>" : "") . "
                <p style='margin-top:20px;'>Connectez-vous pour confirmer ou refuser cette demande.</p>
                <a href='https://www.louwass.com/dashboard?onglet=reservations' style='display:inline-block;background:#1B2F6E;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;margin-top:10px;'>Voir la réservation</a>
            </div>
            <div style='padding:15px;text-align:center;color:#9ca3af;font-size:12px;'>
                © Louwass - Immobilier au Sénégal
            </div>
        </div>";
    }
}
