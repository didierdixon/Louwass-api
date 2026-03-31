<?php
// app/Http/Resources/AgenceDetailResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AgenceDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'          => $this->id,
            'nom'         => $this->nom,
            'slug'        => $this->slug,
            'description' => $this->description,
            'logo'        => $this->logo,

            // ── Contact
            'contact' => [
                'telephone' => $this->telephone,
                'whatsapp'  => $this->whatsapp,
                'email'     => $this->email,
                'site_web'  => $this->site_web,
            ],

            // ── Localisation
            'localisation' => [
                'adresse'   => $this->adresse,
                'ville'     => $this->ville,
                'quartier'  => $this->quartier,
                'latitude'  => $this->latitude,
                'longitude' => $this->longitude,
            ],

            // ── Abonnement
            'abonnement'            => $this->abonnement,
            'abonnement_expire_le'  => $this->abonnement_expire_le
                                           ?->format('d/m/Y'),

            // ── Stats
            'note_moyenne' => $this->note_moyenne,
            'nb_avis'      => $this->nb_avis,
            'nb_annonces'  => $this->nb_annonces,
            'verifie'      => $this->verifie,
            'actif'        => $this->actif,

            // ── Derniers avis
            'avis' => $this->avis->take(5)->map(fn($a) => [
                'id'          => $a->id,
                'note'        => $a->note,
                'commentaire' => $a->commentaire,
                'user'        => [
                    'id'     => $a->user?->id,
                    'nom'    => $a->user?->prenom . ' ' . $a->user?->nom,
                    'avatar' => $a->user?->avatar,
                ],
                'created_at'  => $a->created_at?->format('d/m/Y'),
            ]),

            'created_at' => $this->created_at?->format('d/m/Y'),
        ];
    }
}