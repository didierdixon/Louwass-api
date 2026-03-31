<?php
// app/Models/AlerteRecherche.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlerteRecherche extends Model
{
    protected $table = 'alertes_recherche';

    protected $fillable = [
        'user_id',
        'nom',
        'ville',
        'quartier',
        'type',
        'transaction',
        'prix_min',
        'prix_max',
        'chambres_min',
        'surface_min',
        'active',
        'derniere_notification',
    ];

    protected $casts = [
        'active'                => 'boolean',
        'derniere_notification' => 'datetime',
        'prix_min'              => 'decimal:2',
        'prix_max'              => 'decimal:2',
    ];

    // ── Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}