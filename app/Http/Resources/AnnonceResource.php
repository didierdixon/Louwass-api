<?php
// app/Http/Resources/AnnonceResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AnnonceResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'          => $this->id,
            'titre'       => $this->titre,
            'slug'        => $this->slug,
            'type'        => $this->type,
            'transaction' => $this->transaction,
            'prix'        => $this->prix,
            'devise'      => $this->devise,
            'caution'     => $this->caution,
            'ville'       => $this->ville,
            'quartier'    => $this->quartier?->nom,
            'surface'     => $this->surface,
            'chambres'    => $this->chambres,
            'salles_de_bain' => $this->salles_de_bain,
            'statut'      => $this->statut,
            'sponsorise'  => $this->sponsorise,
            'nb_vues'     => $this->nb_vues,
            'nb_favoris'  => $this->nb_favoris,
            'photo_principale' => $this->photos
                                       ->where('principale', true)
                                       ->first()?->url,
            'created_at'  => $this->created_at?->format('d/m/Y'),
        ];
    }
}