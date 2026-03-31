<?php
// app/Models/Quartier.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quartier extends Model
{
    protected $fillable = [
        'nom',
        'slug',
        'ville',
        'description',
        'prix_moyen_location',
        'prix_moyen_vente',
        'latitude',
        'longitude',
        'actif',
    ];

    protected $casts = [
        'actif'               => 'boolean',
        'prix_moyen_location' => 'decimal:2',
        'prix_moyen_vente'    => 'decimal:2',
        'latitude'            => 'decimal:7',
        'longitude'           => 'decimal:7',
    ];

    // ── Relations
    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class);
    }
}