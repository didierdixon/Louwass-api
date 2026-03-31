<?php
// database/migrations/xxxx_create_visites_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visites', function (Blueprint $table) {
            $table->id();

            // ── Relations
            $table->foreignId('annonce_id')
                  ->constrained('annonces')
                  ->onDelete('cascade');
            $table->foreignId('locataire_id')
                  ->constrained('users')
                  ->onDelete('cascade');
            $table->foreignId('proprietaire_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Date et heure souhaitées
            $table->date('date_souhaitee');
            $table->time('heure_souhaitee');

            // ── Message du locataire
            $table->text('message')->nullable();

            // ── Statut
            $table->enum('statut', [
                'en_attente',  // Envoyée, pas encore traitée
                'confirmee',   // Confirmée par le propriétaire
                'annulee',     // Annulée
                'terminee',    // Visite effectuée
            ])->default('en_attente');

            // ── Note du propriétaire en cas d'annulation
            $table->text('motif_annulation')->nullable();

            // ── Date de confirmation
            $table->timestamp('confirmee_le')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visites');
    }
};