<?php
// app/Models/Conversation.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = [
        'locataire_id',
        'proprietaire_id',
        'annonce_id',
        'dernier_message',
        'dernier_message_le',
        'non_lus_locataire',
        'non_lus_proprietaire',
    ];

    protected $casts = [
        'dernier_message_le' => 'datetime',
    ];

    // ── Relations
    public function locataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locataire_id');
    }

    public function proprietaire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proprietaire_id');
    }

    public function annonce(): BelongsTo
    {
        return $this->belongsTo(Annonce::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)
                    ->orderBy('created_at', 'asc');
    }

    public function dernierMessage(): HasMany
    {
        return $this->hasMany(Message::class)
                    ->latest()
                    ->limit(1);
    }

    // ── Helper : nombre de messages non lus pour l'user connecté
    public function nonLusPour(int $userId): int
    {
        if ($userId === $this->locataire_id) {
            return $this->non_lus_locataire;
        }
        return $this->non_lus_proprietaire;
    }
}