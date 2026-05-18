<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReservationConfirmeeMail extends Mailable
{
    use Queueable, SerializesModels;

    public $reservation;
    public $statut;

    public function __construct($reservation, $statut = 'confirmee')
    {
        $this->reservation = $reservation;
        $this->statut = $statut;
    }

    public function build()
    {
        $sujet = $this->statut === 'confirmee'
            ? 'Réservation confirmée ! - Louwass'
            : 'Réservation refusée - Louwass';

        return $this->subject($sujet)->html($this->generateHtml());
    }

    private function generateHtml()
    {
        $r = $this->reservation;
        $annonce = $r->annonce;
        $isConfirmee = $this->statut === 'confirmee';
        $couleur = $isConfirmee ? '#22c55e' : '#ef4444';
        $icone = $isConfirmee ? '✅' : '❌';
        $titre = $isConfirmee ? 'Réservation confirmée !' : 'Réservation refusée';
        $message = $isConfirmee
            ? 'Le propriétaire a confirmé votre réservation.'
            : 'Le propriétaire a refusé votre demande de réservation.';

        return "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;'>
            <div style='background:#1B2F6E;padding:20px;text-align:center;border-radius:12px 12px 0 0;'>
                <h1 style='color:white;margin:0;font-size:24px;'>Louwass</h1>
            </div>
            <div style='padding:30px;background:#f9fafb;'>
                <h2 style='color:{$couleur};'>{$icone} {$titre}</h2>
                <p>Bonjour {$r->user->prenom},</p>
                <p>{$message}</p>
                <div style='background:white;border-radius:12px;padding:20px;margin:20px 0;border:1px solid #e5e7eb;'>
                    <p style='margin:5px 0;'><strong>Bien :</strong> {$annonce->titre}</p>
                    <p style='margin:5px 0;'><strong>Arrivée :</strong> {$r->date_arrivee->format('d/m/Y')}</p>
                    <p style='margin:5px 0;'><strong>Départ :</strong> {$r->date_depart->format('d/m/Y')}</p>
                    <p style='margin:5px 0;'><strong>Total :</strong> " . number_format($r->prix_total, 0, ',', ' ') . " FCFA</p>
                </div>
                " . ($r->motif_annulation ? "<p style='color:#ef4444;'><strong>Motif :</strong> {$r->motif_annulation}</p>" : "") . "
                <a href='https://www.louwass.com/dashboard?onglet=reservations' style='display:inline-block;background:#1B2F6E;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;margin-top:10px;'>Mon tableau de bord</a>
            </div>
            <div style='padding:15px;text-align:center;color:#9ca3af;font-size:12px;'>
                © Louwass - Immobilier au Sénégal
            </div>
        </div>";
    }
}
