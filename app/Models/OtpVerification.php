<?php
// app/Models/OtpVerification.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpVerification extends Model
{
    protected $fillable = [
        'user_id',
        'telephone',
        'code',
        'utilise',
        'expire_le',
    ];

    protected $casts = [
        'utilise'   => 'boolean',
        'expire_le' => 'datetime',
    ];

    // ── Vérifier si l'OTP est expiré
    public function estExpire(): bool
    {
        return $this->expire_le->isPast();
    }

    // ── Relations
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}