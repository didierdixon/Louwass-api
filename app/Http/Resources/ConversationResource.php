<?php
// app/Http/Resources/ConversationResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray($request): array
    {
        $userId = auth()->id();

        return [
            'id'                 => $this->id,
            'dernier_message'    => $this->dernier_message,
            'dernier_message_le' => $this->dernier_message_le
                                        ?->diffForHumans(),
            'non_lus'            => $this->nonLusPour($userId),

            // ── Annonce concernée
            'annonce' => $this->annonce ? [
                'id'    => $this->annonce->id,
                'titre' => $this->annonce->titre,
                'prix'  => $this->annonce->prix,
                'type'  => $this->annonce->type,
                'photo' => $this->annonce->photos
                                ->where('principale', true)
                                ->first()?->url,
            ] : null,

            // ── Interlocuteur (l'autre personne)
            'interlocuteur' => $this->interlocuteur($userId),

            'created_at' => $this->created_at?->format('d/m/Y'),
        ];
    }

    private function interlocuteur(int $userId): array
    {
        $user = $userId === $this->locataire_id
            ? $this->proprietaire
            : $this->locataire;

        return [
            'id'     => $user?->id,
            'nom'    => $user?->prenom . ' ' . $user?->nom,
            'avatar' => $user?->avatar,
            'role'   => $user?->role,
        ];
    }
}