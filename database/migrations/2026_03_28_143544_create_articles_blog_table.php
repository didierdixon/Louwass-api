<?php
// database/migrations/xxxx_create_articles_blog_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles_blog', function (Blueprint $table) {
            $table->id();

            // ── Auteur
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Catégorie
            $table->foreignId('categorie_id')
                  ->nullable()
                  ->constrained('categories_blog')
                  ->onDelete('set null');

            // ── Contenu
            $table->string('titre');
            $table->string('slug')->unique();
            $table->text('extrait')->nullable()
                  ->comment('Résumé court pour les listes');
            $table->longText('contenu');
            $table->string('image_couverture')->nullable();

            // ── SEO
            $table->string('meta_titre')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('mots_cles')->nullable()
                  ->comment('Mots-clés séparés par des virgules');

            // ── Statut
            $table->enum('statut', [
                'brouillon',
                'publie',
                'archive',
            ])->default('brouillon');

            $table->timestamp('publie_le')->nullable();

            // ── Stats
            $table->integer('nb_vues')->default(0);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles_blog');
    }
};