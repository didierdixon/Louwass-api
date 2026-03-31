<?php
// database/migrations/xxxx_create_agences_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agences', function (Blueprint $table) {
            $table->id();

            // ── Propriétaire du compte agence
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Informations agence
            $table->string('nom');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('telephone');
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->string('site_web')->nullable();

            // ── Localisation
            $table->string('adresse')->nullable();
            $table->string('ville')->default('Dakar');
            $table->string('quartier')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // ── Abonnement
            $table->enum('abonnement', [
                'gratuit',
                'starter',
                'pro',
                'premium',
            ])->default('gratuit');
            $table->timestamp('abonnement_expire_le')->nullable();

            // ── Stats
            $table->integer('nb_annonces')->default(0);
            $table->decimal('note_moyenne', 3, 2)->default(0);
            $table->integer('nb_avis')->default(0);

            // ── Statut
            $table->boolean('verifie')->default(false);
            $table->boolean('actif')->default(true);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agences');
    }
};