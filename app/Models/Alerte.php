<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alerte extends Model
{
    protected $fillable = [
        'user_id', 'nom', 'transaction', 'type_bien', 'ville', 'quartier',
        'prix_min', 'prix_max', 'chambres_min', 'surface_min',
        'actif', 'email_notif', 'derniere_notification',
    ];

    protected $casts = [
        'prix_min' => 'decimal:2',
        'prix_max' => 'decimal:2',
        'actif' => 'boolean',
        'email_notif' => 'boolean',
        'derniere_notification' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function correspond(Annonce $annonce): bool
    {
        if ($this->transaction && $annonce->transaction !== $this->transaction) return false;
        if ($this->type_bien && $annonce->type !== $this->type_bien) return false;
        if ($this->ville && strtolower($annonce->ville) !== strtolower($this->ville)) return false;
        if ($this->quartier) {
            $quartierAnnonce = $annonce->quartier ? $annonce->quartier->nom : null;
            if (!$quartierAnnonce || strtolower($quartierAnnonce) !== strtolower($this->quartier)) return false;
        }
        if ($this->prix_min && $annonce->prix < $this->prix_min) return false;
        if ($this->prix_max && $annonce->prix > $this->prix_max) return false;
        if ($this->chambres_min && $annonce->chambres < $this->chambres_min) return false;
        if ($this->surface_min && $annonce->surface < $this->surface_min) return false;
        return true;
    }
}
