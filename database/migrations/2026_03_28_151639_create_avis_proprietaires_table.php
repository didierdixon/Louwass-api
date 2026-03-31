<?php
// database/migrations/xxxx_create_avis_proprietaires_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avis_proprietaires', function (Blueprint $table) {
            $table->id();

            // ── Qui laisse l'avis
            $table->foreignId('auteur_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Sur qui
            $table->foreignId('proprietaire_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Annonce concernée (optionnel)
            $table->foreignId('annonce_id')
                  ->nullable()
                  ->constrained('annonces')
                  ->onDelete('set null');

            // ── Note et commentaire
            $table->integer('note')
                  ->comment('Note de 1 à 5');
            $table->text('commentaire')->nullable();

            // ── Critères détaillés
            $table->integer('note_communication')->nullable()
                  ->comment('Note communication 1 à 5');
            $table->integer('note_ponctualite')->nullable()
                  ->comment('Note ponctualité 1 à 5');
            $table->integer('note_conformite')->nullable()
                  ->comment('Bien conforme à l\'annonce');

            // ── Statut
            $table->enum('statut', [
                'en_attente',
                'approuve',
                'rejete',
            ])->default('en_attente');

            // ── Un locataire ne peut laisser
            // qu'un seul avis par propriétaire
            $table->unique(['auteur_id', 'proprietaire_id']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avis_proprietaires');
    }
};