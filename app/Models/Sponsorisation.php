<?php
// app/Models/Sponsorisation.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sponsorisation extends Model
{
    protected $fillable = [
        'annonce_id',
        'user_id',
        'formule',
        'montant',
        'devise',
        'debut_le',
        'fin_le',
        'statut_paiement',
        'methode_paiement',
        'reference_paiement',
        'nb_vues_sponsoring',
    ];

    protected $casts = [
        'debut_le' => 'datetime',
        'fin_le'   => 'datetime',
        'montant'  => 'decimal:2',
    ];

    // ── Vérifier si actif
    public function estActif(): bool
    {
        return $this->statut_paiement === 'paye'
            && $this->debut_le <= now()
            && $this->fin_le >= now();
    }

    // ── Relations
    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}