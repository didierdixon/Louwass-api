<?php
// app/Http/Resources/AnnonceDetailResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AnnonceDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'               => $this->id,
            'titre'            => $this->titre,
            'slug'             => $this->slug,
            'description'      => $this->description,
            'type'             => $this->type,
            'transaction'      => $this->transaction,
            'prix'             => $this->prix,
            'devise'           => $this->devise,
            'caution'          => $this->caution,

            // ── Localisation
            'ville'            => $this->ville,
            'adresse'          => $this->adresse,
            'quartier'         => $this->quartier ? [
                'id'  => $this->quartier->id,
                'nom' => $this->quartier->nom,
            ] : null,
            'latitude'         => $this->latitude,
            'longitude'        => $this->longitude,

            // ── Caractéristiques
            'surface'          => $this->surface,
            'chambres'         => $this->chambres,
            'salles_de_bain'   => $this->salles_de_bain,

            // ── Équipements
            'equipements' => [
                'meuble'          => $this->meuble,
                'parking'         => $this->parking,
                'piscine'         => $this->piscine,
                'climatisation'   => $this->climatisation,
                'gardien'         => $this->gardien,
                'wifi'            => $this->wifi,
                'terrasse'        => $this->terrasse,
                'ascenseur'       => $this->ascenseur,
                'cuisine_equipee' => $this->cuisine_equipee,
                'balcon'          => $this->balcon,
            ],

            // ── Contact
            'contact' => [
                'nom'       => $this->nom_proprietaire,
                'telephone' => $this->telephone_contact,
                'whatsapp'  => $this->whatsapp_contact,
                'email'     => $this->email_contact,
            ],

            // ── Propriétaire
            'proprietaire' => $this->user ? [
                'id'     => $this->user->id,
                'nom'    => $this->user->prenom . ' ' . $this->user->nom,
                'avatar' => $this->user->avatar,
                'role'   => $this->user->role,
            ] : null,

            // ── Médias
            'photos' => $this->photos->map(fn($p) => [
                'id'         => $p->id,
                'url'        => $p->url,
                'miniature'  => $p->url_miniature,
                'type'       => $p->type,
                'principale' => $p->principale,
            ]),

            // ── Stats
            'statut'     => $this->statut,
            'sponsorise' => $this->sponsorise,
            'nb_vues'    => $this->nb_vues,
            'nb_favoris' => $this->nb_favoris,
            'nb_contacts'=> $this->nb_contacts,
            'created_at' => $this->created_at?->format('d/m/Y'),
        ];
    }
}