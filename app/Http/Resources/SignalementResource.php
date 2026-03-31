<?php
// app/Http/Resources/SignalementResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SignalementResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'          => $this->id,
            'type_cible'  => $this->type_cible,
            'cible_id'    => $this->cible_id,
            'motif'       => $this->motif,
            'description' => $this->description,
            'statut'      => $this->statut,
            'note_admin'  => $this->note_admin,

            // ── Signalé par
            'signale_par' => [
                'id'    => $this->user?->id,
                'nom'   => $this->user?->prenom . ' ' . $this->user?->nom,
                'email' => $this->user?->email,
            ],

            // ── Traité par
            'traite_par' => $this->traitePar ? [
                'id'  => $this->traitePar->id,
                'nom' => $this->traitePar->prenom . ' ' . $this->traitePar->nom,
            ] : null,

            'traite_le'  => $this->traite_le?->format('d/m/Y H:i'),
            'created_at' => $this->created_at?->format('d/m/Y H:i'),
        ];
    }
}