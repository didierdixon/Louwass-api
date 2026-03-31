<?php
// database/migrations/xxxx_create_signalements_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signalements', function (Blueprint $table) {
            $table->id();

            // ── Qui signale
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Ce qui est signalé
            $table->enum('type_cible', [
                'annonce',
                'utilisateur',
                'agence',
            ]);
            $table->unsignedBigInteger('cible_id');

            // ── Motif
            $table->enum('motif', [
                'arnaque',
                'contenu_inapproprie',
                'doublon',
                'fausses_informations',
                'prix_incorrect',
                'photos_incorrectes',
                'autre',
            ]);

            $table->text('description')->nullable();

            // ── Statut du traitement
            $table->enum('statut', [
                'en_attente',
                'en_cours',
                'traite',
                'rejete',
            ])->default('en_attente');

            // ── Note de l'admin
            $table->text('note_admin')->nullable();
            $table->foreignId('traite_par')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');
            $table->timestamp('traite_le')->nullable();

            // ── Un user ne peut pas signaler le même contenu deux fois
            $table->unique(['user_id', 'type_cible', 'cible_id']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signalements');
    }
};