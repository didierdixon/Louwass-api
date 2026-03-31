<?php
// app/Models/AvisProprietaire.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AvisProprietaire extends Model
{
    protected $table = 'avis_proprietaires';

    protected $fillable = [
        'auteur_id',
        'proprietaire_id',
        'annonce_id',
        'note',
        'commentaire',
        'note_communication',
        'note_ponctualite',
        'note_conformite',
        'statut',
    ];

    protected $casts = [
        'note'               => 'integer',
        'note_communication' => 'integer',
        'note_ponctualite'   => 'integer',
        'note_conformite'    => 'integer',
    ];

    // ── Scopes
    public function scopeApprouve($query)
    {
        return $query->where('statut', 'approuve');
    }

    // ── Relations
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function proprietaire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proprietaire_id');
    }

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }
}