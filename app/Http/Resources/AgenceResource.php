<?php
// app/Http/Resources/AgenceResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AgenceResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'           => $this->id,
            'nom'          => $this->nom,
            'slug'         => $this->slug,
            'logo'         => $this->logo,
            'telephone'    => $this->telephone,
            'whatsapp'     => $this->whatsapp,
            'ville'        => $this->ville,
            'quartier'     => $this->quartier,
            'abonnement'   => $this->abonnement,
            'verifie'      => $this->verifie,
            'note_moyenne' => $this->note_moyenne,
            'nb_avis'      => $this->nb_avis,
            'nb_annonces'  => $this->nb_annonces,
            'created_at'   => $this->created_at?->format('d/m/Y'),
        ];
    }
}