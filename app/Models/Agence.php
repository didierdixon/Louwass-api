<?php
// app/Models/Agence.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Agence extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'nom',
        'slug',
        'description',
        'logo',
        'telephone',
        'whatsapp',
        'email',
        'site_web',
        'adresse',
        'ville',
        'quartier',
        'latitude',
        'longitude',
        'abonnement',
        'abonnement_expire_le',
        'nb_annonces',
        'note_moyenne',
        'nb_avis',
        'verifie',
        'actif',
    ];

    protected $casts = [
        'verifie'              => 'boolean',
        'actif'                => 'boolean',
        'note_moyenne'         => 'decimal:2',
        'abonnement_expire_le' => 'datetime',
        'latitude'             => 'decimal:7',
        'longitude'            => 'decimal:7',
    ];

    // ── Générer slug automatiquement
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($agence) {
            $agence->slug = Str::slug($agence->nom) . '-' . uniqid();
        });
    }

    // ── Scope agences actives
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    // ── Scope agences vérifiées
    public function scopeVerifie($query)
    {
        return $query->where('verifie', true);
    }

    // ── Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class, 'user_id', 'user_id');
    }

    public function avis(): HasMany
    {
        return $this->hasMany(AvisAgence::class);
    }

    // ── Recalculer la note moyenne
    public function recalculerNote(): void
    {
        $moyenne = $this->avis()->avg('note') ?? 0;
        $nbAvis  = $this->avis()->count();

        $this->update([
            'note_moyenne' => round($moyenne, 2),
            'nb_avis'      => $nbAvis,
        ]);
    }
}