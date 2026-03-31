<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class QuartierResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'                  => $this->id,
            'nom'                 => $this->nom,
            'slug'                => $this->slug,
            'ville'               => $this->ville,
            'prix_moyen_location' => $this->prix_moyen_location,
            'prix_moyen_vente'    => $this->prix_moyen_vente,
            'latitude'            => $this->latitude,
            'longitude'           => $this->longitude,
            'nb_annonces'         => $this->annonces()
                                         ->actif()
                                         ->count(),
        ];
    }
}