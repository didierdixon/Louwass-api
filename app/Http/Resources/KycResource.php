<?php
// app/Http/Resources/KycResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class KycResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'             => $this->id,
            'type_document'  => $this->type_document,
            'statut'         => $this->statut,
            'motif_rejet'    => $this->motif_rejet,

            // ── Documents (URLs)
            'documents' => [
                'recto'  => $this->document_recto,
                'verso'  => $this->document_verso,
                'selfie' => $this->selfie,
            ],

            // ── Infos document
            'infos_document' => [
                'nom'             => $this->nom_document,
                'prenom'          => $this->prenom_document,
                'numero'          => $this->numero_document,
                'date_naissance'  => $this->date_naissance?->format('d/m/Y'),
                'date_expiration' => $this->date_expiration?->format('d/m/Y'),
                'expire'          => $this->date_expiration?->isPast() ?? false,
            ],

            // ── Traitement
            'traite_par' => $this->traitePar ? [
                'id'  => $this->traitePar->id,
                'nom' => $this->traitePar->prenom . ' ' . $this->traitePar->nom,
            ] : null,
            'traite_le'  => $this->traite_le?->format('d/m/Y H:i'),
            'created_at' => $this->created_at?->format('d/m/Y H:i'),
        ];
    }
}