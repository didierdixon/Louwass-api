<?php
// app/Models/ArticleBlog.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ArticleBlog extends Model
{
    use SoftDeletes;

    protected $table = 'articles_blog';

    protected $fillable = [
        'user_id',
        'categorie_id',
        'titre',
        'slug',
        'extrait',
        'contenu',
        'image_couverture',
        'meta_titre',
        'meta_description',
        'mots_cles',
        'statut',
        'publie_le',
        'nb_vues',
    ];

    protected $casts = [
        'publie_le' => 'datetime',
    ];

    // ── Générer slug automatiquement
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($article) {
            $article->slug = Str::slug($article->titre) . '-' . uniqid();
        });
    }

    // ── Scopes
    public function scopePublie($query)
    {
        return $query->where('statut', 'publie')
                     ->where('publie_le', '<=', now());
    }

    // ── Relations
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategorieBlog::class, 'categorie_id');
    }
}