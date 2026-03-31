<?php
// app/Models/PhotoAnnonce.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhotoAnnonce extends Model
{
    protected $table = 'photos_annonce';

    protected $fillable = [
        'annonce_id',
        'url',
        'url_miniature',
        'type',
        'principale',
        'ordre',
    ];

    protected $casts = [
        'principale' => 'boolean',
    ];

    // ── Relations
    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }
}