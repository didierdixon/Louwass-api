<?php
// app/Models/Signalement.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Signalement extends Model
{
    protected $fillable = [
        'user_id',
        'type_cible',
        'cible_id',
        'motif',
        'description',
        'statut',
        'note_admin',
        'traite_par',
        'traite_le',
    ];

    protected $casts = [
        'traite_le' => 'datetime',
    ];

    // ── Scopes
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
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

    // ── Récupérer la cible dynamiquement
    public function getCibleAttribute()
    {
        return match ($this->type_cible) {
            'annonce'      => Annonce::find($this->cible_id),
            'utilisateur'  => User::find($this->cible_id),
            'agence'       => Agence::find($this->cible_id),
            default        => null,
        };
    }
}