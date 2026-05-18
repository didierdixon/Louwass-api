<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = [
        'annonce_id',
        'user_id',
        'date_arrivee',
        'date_depart',
        'nb_nuits',
        'prix_par_nuit',
        'prix_total',
        'nb_voyageurs',
        'message',
        'statut',
        'motif_annulation',
        'confirmee_le',
        'annulee_le',
    ];

    protected $casts = [
        'date_arrivee' => 'date',
        'date_depart' => 'date',
        'prix_par_nuit' => 'decimal:2',
        'prix_total' => 'decimal:2',
        'confirmee_le' => 'datetime',
        'annulee_le' => 'datetime',
    ];

    public function annonce()
    {
        return $this->belongsTo(Annonce::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
