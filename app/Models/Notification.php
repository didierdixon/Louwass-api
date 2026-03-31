<?php
// app/Models/Notification.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'titre',
        'message',
        'data',
        'lu',
        'lu_le',
    ];

    protected $casts = [
        'data'   => 'array',
        'lu'     => 'boolean',
        'lu_le'  => 'datetime',
    ];

    // ── Scopes
    public function scopeNonLu($query)
    {
        return $query->where('lu', false);
    }

    // ── Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Helper statique pour créer une notification
    public static function envoyer(
        int    $userId,
        string $type,
        string $titre,
        string $message,
        array  $data = []
    ): self {
        return self::create([
            'user_id' => $userId,
            'type'    => $type,
            'titre'   => $titre,
            'message' => $message,
            'data'    => $data,
        ]);
    }
}