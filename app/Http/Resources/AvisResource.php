<?php
// app/Http/Resources/AvisResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AvisResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'      => $this->id,
            'note'    => $this->note,
            'commentaire' => $this->commentaire,
            'statut'  => $this->statut,

            // ── Notes détaillées
            'notes_details' => [
                'communication' => $this->note_communication,
                'ponctualite'   => $this->note_ponctualite,
                'conformite'    => $this->note_conformite,
            ],

            // ── Auteur de l'avis
            'auteur' => [
                'id'     => $this->auteur?->id,
                'nom'    => $this->auteur?->prenom
                         . ' ' . $this->auteur?->nom,
                'avatar' => $this->auteur?->avatar,
            ],

            // ── Annonce concernée
            'annonce' => $this->annonce ? [
                'id'    => $this->annonce->id,
                'titre' => $this->annonce->titre,
                'type'  => $this->annonce->type,
            ] : null,

            'created_at' => $this->created_at?->format('d/m/Y'),
        ];
    }
}