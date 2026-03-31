<?php
// app/Http/Resources/ArticleBlogDetailResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ArticleBlogDetailResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'               => $this->id,
            'titre'            => $this->titre,
            'slug'             => $this->slug,
            'extrait'          => $this->extrait,
            'contenu'          => $this->contenu,
            'image_couverture' => $this->image_couverture,
            'statut'           => $this->statut,
            'nb_vues'          => $this->nb_vues,
            'publie_le'        => $this->publie_le?->format('d/m/Y'),

            // ── SEO
            'seo' => [
                'meta_titre'       => $this->meta_titre ?? $this->titre,
                'meta_description' => $this->meta_description ?? $this->extrait,
                'mots_cles'        => $this->mots_cles,
            ],

            // ── Catégorie
            'categorie' => $this->categorie ? [
                'id'  => $this->categorie->id,
                'nom' => $this->categorie->nom,
                'slug'=> $this->categorie->slug,
            ] : null,

            // ── Auteur
            'auteur' => [
                'id'     => $this->auteur?->id,
                'nom'    => $this->auteur?->prenom . ' ' . $this->auteur?->nom,
                'avatar' => $this->auteur?->avatar,
            ],

            'created_at' => $this->created_at?->format('d/m/Y'),
            'updated_at' => $this->updated_at?->format('d/m/Y'),
        ];
    }
}