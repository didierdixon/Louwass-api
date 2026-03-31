<?php

namespace App\Http\Resources;

use App\Models\Annonce;
use Illuminate\Http\Resources\Json\JsonResource;

class QuartierDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        $annonces      = Annonce::actif()->where('quartier_id', $this->id);
        $statsLocation = (clone $annonces)->where('transaction', 'location');
        $statsVente    = (clone $annonces)->where('transaction', 'vente');

        return [
            'id'          => $this->id,
            'nom'         => $this->nom,
            'slug'        => $this->slug,
            'ville'       => $this->ville,
            'description' => $this->description,
            'localisation' => [
                'latitude'  => $this->latitude,
                'longitude' => $this->longitude,
            ],
            'prix' => [
                'location' => [
                    'moyen' => $this->prix_moyen_location ?? $statsLocation->avg('prix'),
                    'min'   => $statsLocation->min('prix'),
                    'max'   => $statsLocation->max('prix'),
                ],
                'vente' => [
                    'moyen' => $this->prix_moyen_vente ?? $statsVente->avg('prix'),
                    'min'   => $statsVente->min('prix'),
                    'max'   => $statsVente->max('prix'),
                ],
            ],
            'annonces' => [
                'total'    => (clone $annonces)->count(),
                'location' => $statsLocation->count(),
                'vente'    => $statsVente->count(),
                'par_type' => [
                    'chambre'     => (clone $annonces)->where('type', 'chambre')->count(),
                    'appartement' => (clone $annonces)->where('type', 'appartement')->count(),
                    'villa'       => (clone $annonces)->where('type', 'villa')->count(),
                    'studio'      => (clone $annonces)->where('type', 'studio')->count(),
                    'maison'      => (clone $annonces)->where('type', 'maison')->count(),
                    'bureau'      => (clone $annonces)->where('type', 'bureau')->count(),
                ],
            ],
            'dernieres_annonces' => AnnonceResource::collection(
                (clone $annonces)->with(['photos'])->latest()->limit(6)->get()
            ),
            'created_at' => $this->created_at?->format('d/m/Y'),
        ];
    }
}