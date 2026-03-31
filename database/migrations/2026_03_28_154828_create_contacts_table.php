<?php
// database/migrations/xxxx_create_contacts_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();

            // ── Expéditeur
            $table->string('nom');
            $table->string('email');
            $table->string('telephone')->nullable();

            // ── Message
            $table->enum('sujet', [
                'question_generale',
                'probleme_technique',
                'signalement',
                'partenariat',
                'presse',
                'autre',
            ]);
            $table->text('message');

            // ── Utilisateur connecté (optionnel)
            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');

            // ── Traitement
            $table->enum('statut', [
                'nouveau',
                'en_cours',
                'traite',
            ])->default('nouveau');

            $table->text('reponse_admin')->nullable();
            $table->foreignId('traite_par')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');
            $table->timestamp('traite_le')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};