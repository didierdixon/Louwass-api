<?php
// app/Http/Resources/NotificationResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'         => $this->id,
            'type'       => $this->type,
            'titre'      => $this->titre,
            'message'    => $this->message,
            'data'       => $this->data,
            'lu'         => $this->lu,
            'lu_le'      => $this->lu_le?->format('d/m/Y H:i'),
            'icone'      => $this->getIcone(),
            'couleur'    => $this->getCouleur(),
            'created_at' => $this->created_at?->diffForHumans(),
        ];
    }

    private function getIcone(): string
    {
        return match ($this->type) {
            'nouvelle_visite'    => '📅',
            'visite_confirmee'   => '✅',
            'visite_annulee'     => '❌',
            'nouveau_message'    => '💬',
            'annonce_validee'    => '🎉',
            'annonce_rejetee'    => '🚫',
            'annonce_suspendue'  => '⚠️',
            'nouvelle_annonce'   => '🏠',
            'favori_dispo'       => '❤️',
            'signalement_traite' => '🔍',
            'abonnement_expire'  => '⏰',
            default              => '🔔',
        };
    }

    private function getCouleur(): string
    {
        return match ($this->type) {
            'annonce_validee',
            'visite_confirmee'   => 'success',
            'annonce_rejetee',
            'visite_annulee',
            'annonce_suspendue'  => 'danger',
            'abonnement_expire'  => 'warning',
            default              => 'info',
        };
    }
}