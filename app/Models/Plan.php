<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = [
        'nom', 'slug', 'description', 'prix', 'devise', 'periode',
        'max_annonces', 'max_photos', 'sponsorings_offerts', 'reduction_sponsoring',
        'badge_pro', 'badge_agence', 'stats_avancees', 'page_vitrine',
        'support_prioritaire', 'priorite_recherche', 'actif', 'ordre',
    ];

    protected $casts = [
        'prix' => 'decimal:2',
        'badge_pro' => 'boolean',
        'badge_agence' => 'boolean',
        'stats_avancees' => 'boolean',
        'page_vitrine' => 'boolean',
        'support_prioritaire' => 'boolean',
        'priorite_recherche' => 'boolean',
        'actif' => 'boolean',
    ];

    public function abonnements()
    {
        return $this->hasMany(Abonnement::class);
    }
}
