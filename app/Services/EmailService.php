<?php
// app/Services/EmailService.php

namespace App\Services;

use App\Mail\AnnonceRejeteedMail;
use App\Mail\AnnonceValideeMail;
use App\Mail\BienvenueMail;
use App\Mail\NouveauMessageMail;
use App\Mail\NouvelleVisiteMail;
use App\Mail\VisiteConfirmeeMail;
use App\Models\Annonce;
use App\Models\Message;
use App\Models\User;
use App\Models\Visite;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailService
{
    // ── Email de bienvenue
    public static function bienvenue(User $user): void
    {
        self::envoyer($user->email, new BienvenueMail($user));
    }

    // ── Nouvelle visite (propriétaire)
    public static function nouvelleVisite(Visite $visite): void
    {
        $visite->load(['proprietaire', 'locataire', 'annonce']);
        if ($visite->proprietaire?->email) {
            self::envoyer($visite->proprietaire->email, new NouvelleVisiteMail($visite));
        }
    }

    // ── Visite confirmée (locataire)
    public static function visiteConfirmee(Visite $visite): void
    {
        $visite->load(['locataire', 'proprietaire', 'annonce.quartier']);
        if ($visite->locataire?->email) {
            self::envoyer($visite->locataire->email, new VisiteConfirmeeMail($visite));
        }
    }

    // ── Annonce validée (propriétaire)
    public static function annonceValidee(Annonce $annonce): void
    {
        $annonce->load('user');
        if ($annonce->user?->email) {
            self::envoyer($annonce->user->email, new AnnonceValideeMail($annonce));
        }
    }

    // ── Annonce rejetée (propriétaire)
    public static function annonceRejetee(Annonce $annonce, string $motif): void
    {
        $annonce->load('user');
        if ($annonce->user?->email) {
            self::envoyer($annonce->user->email, new AnnonceRejeteedMail($annonce, $motif));
        }
    }

    // ── Nouveau message
    public static function nouveauMessage(Message $message, string $nomExpediteur, string $emailDestinataire): void
    {
        $message->load('conversation.annonce');
        self::envoyer($emailDestinataire, new NouveauMessageMail($message, $nomExpediteur));
    }

    // ── Envoi centralisé avec gestion des erreurs
    private static function envoyer(string $email, $mailable): void
    {
        try {
            Mail::to($email)->send($mailable);
        } catch (\Exception $e) {
            Log::error('Erreur envoi email', [
                'email'  => $email,
                'erreur' => $e->getMessage(),
            ]);
        }
    }
}