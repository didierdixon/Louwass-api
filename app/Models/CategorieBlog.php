<?php
// app/Models/CategorieBlog.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CategorieBlog extends Model
{
    protected $table = 'categories_blog';

    protected $fillable = [
        'nom',
        'slug',
        'description',
        'actif',
    ];

    protected $casts = [
        'actif' => 'boolean',
    ];

    // ── Générer slug automatiquement
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($categorie) {
            $categorie->slug = Str::slug($categorie->nom);
        });
    }

    // ── Relations
    public function articles(): HasMany
    {
        return $this->hasMany(ArticleBlog::class, 'categorie_id');
    }
}