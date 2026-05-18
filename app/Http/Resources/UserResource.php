<?php
// app/Http/Resources/UserResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'                 => $this->id,
            'nom'                => $this->nom,
            'prenom'             => $this->prenom,
            'nom_complet'        => $this->prenom . ' ' . $this->nom,
            'email'              => $this->email,
            'telephone'          => $this->telephone,
            'role'               => $this->role,
            'permissions'        => $this->permissions,
            'avatar'             => $this->avatar,
            'whatsapp'           => $this->whatsapp,
            'telephone_verifie'  => $this->telephone_verifie,
            'email_verifie'      => $this->email_verifie,

                        // ── KYC & Badges
            'kyc_verifie'        => $this->kyc_verifie,          // ← nouveau
            'kyc_verifie_le'     => $this->kyc_verifie_le?->format('d/m/Y'), // ← nouveau
            'score_fiabilite'    => $this->score_fiabilite,       // ← nouveau
            'badges'             => $this->badges,                // ← nouveau

            'actif'              => $this->actif,
            'created_at'         => $this->created_at?->format('d/m/Y'),
        ];
    }
}
