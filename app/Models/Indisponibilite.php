<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Indisponibilite extends Model
{
    protected $fillable = [
        'annonce_id',
        'date_debut',
        'date_fin',
        'motif',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];

    public function annonce()
    {
        return $this->belongsTo(Annonce::class);
    }
}
