<?php
// app/Http/Resources/VisiteResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VisiteResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'             => $this->id,
            'statut'         => $this->statut,
            'date_souhaitee' => $this->date_souhaitee?->format('d/m/Y'),
            'heure_souhaitee'=> $this->heure_souhaitee,
            'message'        => $this->message,
            'motif_annulation' => $this->motif_annulation,
            'confirmee_le'   => $this->confirmee_le?->format('d/m/Y H:i'),

            // ── Annonce
            'annonce' => $this->annonce ? [
                'id'    => $this->annonce->id,
                'titre' => $this->annonce->titre,
                'prix'  => $this->annonce->prix,
                'type'  => $this->annonce->type,
                'ville' => $this->annonce->ville,
                'photo' => $this->annonce->photos
                                ->where('principale', true)
                                ->first()?->url,
            ] : null,

            // ── Locataire
            'locataire' => $this->locataire ? [
                'id'        => $this->locataire->id,
                'nom'       => $this->locataire->prenom . ' ' . $this->locataire->nom,
                'telephone' => $this->locataire->telephone,
                'avatar'    => $this->locataire->avatar,
            ] : null,

            // ── Propriétaire
            'proprietaire' => $this->proprietaire ? [
                'id'        => $this->proprietaire->id,
                'nom'       => $this->proprietaire->prenom . ' ' . $this->proprietaire->nom,
                'telephone' => $this->proprietaire->telephone,
                'avatar'    => $this->proprietaire->avatar,
            ] : null,

            'created_at' => $this->created_at?->format('d/m/Y H:i'),
        ];
    }
}