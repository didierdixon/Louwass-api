<?php
// database/migrations/xxxx_create_sponsorisations_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsorisations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('annonce_id')
                  ->constrained('annonces')
                  ->onDelete('cascade');
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Formule choisie
            $table->enum('formule', [
                'starter',   // 7 jours
                'pro',       // 15 jours
                'premium',   // 30 jours
            ]);

            // ── Prix payé
            $table->decimal('montant', 10, 2);
            $table->string('devise')->default('XOF');

            // ── Durée
            $table->timestamp('debut_le');
            $table->timestamp('fin_le');

            // ── Paiement
            $table->enum('statut_paiement', [
                'en_attente',  // Paiement initié
                'paye',        // Paiement confirmé
                'echoue',      // Paiement échoué
                'rembourse',   // Remboursé
            ])->default('en_attente');

            $table->enum('methode_paiement', [
                'orange_money',
                'wave',
                'free_money',
                'carte',
                'admin',       // Offert par l'admin
            ])->nullable();

            $table->string('reference_paiement')->nullable()
                  ->comment('Référence transaction Orange Money / Wave');

            // ── Stats
            $table->integer('nb_vues_sponsoring')->default(0)
                  ->comment('Vues générées pendant le sponsoring');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsorisations');
    }
};