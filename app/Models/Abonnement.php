<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Abonnement extends Model
{
    protected $fillable = [
        'user_id', 'plan_id', 'debut', 'fin', 'statut',
        'methode_paiement', 'reference_paiement', 'montant_paye',
        'renouvellement_auto', 'annule_le',
    ];

    protected $casts = [
        'debut' => 'date',
        'fin' => 'date',
        'montant_paye' => 'decimal:2',
        'renouvellement_auto' => 'boolean',
        'annule_le' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function estActif(): bool
    {
        return in_array($this->statut, ['actif', 'essai']) && $this->fin >= now()->toDateString();
    }
}
