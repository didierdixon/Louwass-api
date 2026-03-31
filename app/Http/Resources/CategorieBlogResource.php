<?php
// app/Http/Resources/CategorieBlogResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CategorieBlogResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'          => $this->id,
            'nom'         => $this->nom,
            'slug'        => $this->slug,
            'description' => $this->description,
            'nb_articles' => $this->articles()
                                  ->publie()
                                  ->count(),
        ];
    }
}