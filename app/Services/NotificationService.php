<?php
// app/Services/NotificationService.php

namespace App\Services;

use App\Models\Notification;

class NotificationService
{
    // ── Nouvelle demande de visite (propriétaire)
    public static function nouvelleVisite(
        int $proprietaireId,
        int $annonceId,
        string $titreBien,
        string $nomLocataire,
        string $dateVisite
    ): void {
        Notification::envoyer(
            userId:  $proprietaireId,
            type:    'nouvelle_visite',
            titre:   'Nouvelle demande de visite',
            message: "{$nomLocataire} souhaite visiter votre bien \"{$titreBien}\" le {$dateVisite}.",
            data:    ['annonce_id' => $annonceId],
        );
    }

    // ── Visite confirmée (locataire)
    public static function visiteConfirmee(
        int $locataireId,
        int $annonceId,
        string $titreBien,
        string $dateVisite
    ): void {
        Notification::envoyer(
            userId:  $locataireId,
            type:    'visite_confirmee',
            titre:   'Visite confirmée ✅',
            message: "Votre visite pour \"{$titreBien}\" a été confirmée le {$dateVisite}.",
            data:    ['annonce_id' => $annonceId],
        );
    }

    // ── Visite annulée
    public static function visiteAnnulee(
        int $userId,
        int $annonceId,
        string $titreBien,
        string $motif = ''
    ): void {
        Notification::envoyer(
            userId:  $userId,
            type:    'visite_annulee',
            titre:   'Visite annulée',
            message: "La visite pour \"{$titreBien}\" a été annulée."
                   . ($motif ? " Motif : {$motif}" : ''),
            data:    ['annonce_id' => $annonceId],
        );
    }

    // ── Nouveau message
    public static function nouveauMessage(
        int $destinataireId,
        int $conversationId,
        string $nomExpediteur
    ): void {
        Notification::envoyer(
            userId:  $destinataireId,
            type:    'nouveau_message',
            titre:   'Nouveau message',
            message: "{$nomExpediteur} vous a envoyé un message.",
            data:    ['conversation_id' => $conversationId],
        );
    }

    // ── Annonce validée (propriétaire)
    public static function annonceValidee(
        int $proprietaireId,
        int $annonceId,
        string $titreBien
    ): void {
        Notification::envoyer(
            userId:  $proprietaireId,
            type:    'annonce_validee',
            titre:   'Annonce publiée 🎉',
            message: "Votre annonce \"{$titreBien}\" a été validée et est maintenant visible.",
            data:    ['annonce_id' => $annonceId],
        );
    }

    // ── Annonce rejetée (propriétaire)
    public static function annonceRejetee(
        int $proprietaireId,
        int $annonceId,
        string $titreBien,
        string $motif
    ): void {
        Notification::envoyer(
            userId:  $proprietaireId,
            type:    'annonce_rejetee',
            titre:   'Annonce rejetée',
            message: "Votre annonce \"{$titreBien}\" a été rejetée. Motif : {$motif}",
            data:    ['annonce_id' => $annonceId],
        );
    }

    // ── Nouvelle annonce correspondant à une alerte (locataire)
    public static function nouvelleAnnonceAlerte(
        int $locataireId,
        int $annonceId,
        string $titreBien,
        string $nomAlerte
    ): void {
        Notification::envoyer(
            userId:  $locataireId,
            type:    'nouvelle_annonce',
            titre:   'Nouvelle annonce pour vous 🏠',
            message: "Une annonce correspond à votre alerte \"{$nomAlerte}\" : {$titreBien}.",
            data:    ['annonce_id' => $annonceId],
        );
    }

    // ── Signalement traité
    public static function signalementTraite(
        int $userId,
        string $statut,
        string $noteAdmin
    ): void {
        Notification::envoyer(
            userId:  $userId,
            type:    'signalement_traite',
            titre:   'Signalement traité',
            message: "Votre signalement a été {$statut}."
                   . ($noteAdmin ? " Note : {$noteAdmin}" : ''),
            data:    [],
        );
    }
}