<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EspacePub extends Model
{
    protected $table = 'espaces_pub';

    protected $fillable = [
        'titre', 'description', 'image', 'lien', 'position',
        'annonceur_nom', 'annonceur_tel', 'annonceur_email',
        'prix_mensuel', 'actif', 'date_debut', 'date_fin',
        'nb_vues', 'nb_clics',
    ];

    protected $casts = [
        'actif' => 'boolean',
        'prix_mensuel' => 'decimal:2',
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];

    public function scopeActif($query)
    {
        return $query->where('actif', true)
            ->where(function ($q) {
                $q->whereNull('date_fin')
                  ->orWhere('date_fin', '>=', now());
            });
    }
}
