<?php
// app/Models/PageLegale.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageLegale extends Model
{
    protected $table = 'pages_legales';

    protected $fillable = [
        'type',
        'titre',
        'contenu',
        'version',
        'mise_a_jour_le',
        'actif',
    ];

    protected $casts = [
        'actif'          => 'boolean',
        'mise_a_jour_le' => 'datetime',
    ];
}