<?php
// app/Http/Resources/MessageResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'          => $this->id,
            'contenu'     => $this->contenu,
            'type'        => $this->type,
            'fichier_url' => $this->fichier_url,
            'lu'          => $this->lu,
            'lu_le'       => $this->lu_le?->format('d/m/Y H:i'),
            'est_moi'     => $this->expediteur_id === auth()->id(),

            // ── Expéditeur
            'expediteur' => [
                'id'     => $this->expediteur?->id,
                'nom'    => $this->expediteur?->prenom . ' ' . $this->expediteur?->nom,
                'avatar' => $this->expediteur?->avatar,
            ],

            'created_at' => $this->created_at?->format('d/m/Y H:i'),
        ];
    }
}