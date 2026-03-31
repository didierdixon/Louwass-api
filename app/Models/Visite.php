<?php
// app/Models/Visite.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visite extends Model
{
    protected $fillable = [
        'annonce_id',
        'locataire_id',
        'proprietaire_id',
        'date_souhaitee',
        'heure_souhaitee',
        'message',
        'statut',
        'motif_annulation',
        'confirmee_le',
    ];

    protected $casts = [
        'date_souhaitee' => 'date',
        'confirmee_le'   => 'datetime',
    ];

    // ── Scopes
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    public function scopeConfirmee($query)
    {
        return $query->where('statut', 'confirmee');
    }

    // ── Relations
    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }

    public function locataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locataire_id');
    }

    public function proprietaire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proprietaire_id');
    }
}