<?php
// app/Models/Annonce.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Annonce extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'quartier_id',
        'adresse',
        'ville',
        'latitude',
        'longitude',
        'titre',
        'slug',
        'description',
        'type',
        'transaction',
        'prix',
        'devise',
        'caution',
        'chambres',
        'salles_de_bain',
        'surface',
        'meuble',
        'parking',
        'piscine',
        'climatisation',
        'gardien',
        'wifi',
        'terrasse',
        'ascenseur',
        'cuisine_equipee',
        'balcon',
        'telephone_contact',
        'whatsapp_contact',
        'email_contact',
        'nom_proprietaire',
        'statut',
        'sponsorise',
        'sponsorise_jusqu_au',
        'nb_vues',
        'nb_contacts',
        'nb_favoris',
        'type_titre',
        'prix_par_nuit',
'nuits_minimum',
'heure_checkin',
'heure_checkout',
'capacite',
'sonorisation',
'eclairage_evenementiel',
'cuisine_traiteur',
'espace_exterieur',
'salle_vip',
'groupe_electrogene',
'tables_chaises',
'decoration',
'vestiaire',
'ecran_projecteur',
    ];

    protected $casts = [
        'meuble'               => 'boolean',
        'parking'              => 'boolean',
        'piscine'              => 'boolean',
        'climatisation'        => 'boolean',
        'gardien'              => 'boolean',
        'wifi'                 => 'boolean',
        'terrasse'             => 'boolean',
        'ascenseur'            => 'boolean',
        'cuisine_equipee'      => 'boolean',
        'balcon'               => 'boolean',
        'sponsorise'           => 'boolean',
        'sponsorise_jusqu_au'  => 'datetime',
        'prix'                 => 'decimal:2',
'prix_par_nuit' => 'decimal:2',
'nuits_minimum' => 'integer',
    ];

    // ── Générer le slug automatiquement
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($annonce) {
            $annonce->slug = Str::slug($annonce->titre) . '-' . uniqid();
        });
    }

    // ── Scopes
    public function scopeActif($query)
    {
        return $query->where('statut', 'actif');
    }

    public function scopeSponsorie($query)
    {
        return $query->where('sponsorise', true)
                     ->where('sponsorise_jusqu_au', '>=', now());
    }

    // ── Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quartier(): BelongsTo
    {
        return $this->belongsTo(Quartier::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PhotoAnnonce::class)
                    ->orderBy('ordre');
    }

    public function photoprincipale(): HasMany
    {
        return $this->hasMany(PhotoAnnonce::class)
                    ->where('principale', true)
                    ->limit(1);
    }


        // ── Favoris
    public function favoris(): HasMany
    {
        return $this->hasMany(Favori::class);
    }

        // ── Visites
    public function visites(): HasMany
    {
        return $this->hasMany(Visite::class);
    }

public function reservations()
{
    return $this->hasMany(Reservation::class);
}

public function indisponibilites()
{
    return $this->hasMany(Indisponibilite::class);
}
}
