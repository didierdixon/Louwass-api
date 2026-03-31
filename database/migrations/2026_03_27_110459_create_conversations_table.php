<?php
// database/migrations/xxxx_create_conversations_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();

            // ── Participants
            $table->foreignId('locataire_id')
                  ->constrained('users')
                  ->onDelete('cascade');
            $table->foreignId('proprietaire_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Annonce concernée
            $table->foreignId('annonce_id')
                  ->nullable()
                  ->constrained('annonces')
                  ->onDelete('set null');

            // ── Dernier message (pour affichage rapide)
            $table->text('dernier_message')->nullable();
            $table->timestamp('dernier_message_le')->nullable();

            // ── Messages non lus
            $table->integer('non_lus_locataire')->default(0);
            $table->integer('non_lus_proprietaire')->default(0);

            // ── Une seule conversation par paire (locataire + proprio + annonce)
            $table->unique(['locataire_id', 'proprietaire_id', 'annonce_id']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};