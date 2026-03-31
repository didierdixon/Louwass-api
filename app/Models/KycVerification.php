<?php
// app/Models/KycVerification.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class KycVerification extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'type_document',
        'document_recto',
        'document_verso',
        'selfie',
        'nom_document',
        'prenom_document',
        'numero_document',
        'date_naissance',
        'date_expiration',
        'statut',
        'motif_rejet',
        'traite_par',
        'traite_le',
    ];

    protected $casts = [
        'date_naissance'  => 'date',
        'date_expiration' => 'date',
        'traite_le'       => 'datetime',
    ];

    // ── Scopes
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    public function scopeApprouve($query)
    {
        return $query->where('statut', 'approuve');
    }

    // ── Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function traitePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traite_par');
    }
}