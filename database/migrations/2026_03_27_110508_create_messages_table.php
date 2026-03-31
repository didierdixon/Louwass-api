<?php
// database/migrations/xxxx_create_messages_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();

            // ── Relations
            $table->foreignId('conversation_id')
                  ->constrained('conversations')
                  ->onDelete('cascade');
            $table->foreignId('expediteur_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Contenu
            $table->text('contenu');

            // ── Type de message
            $table->enum('type', [
                'texte',
                'image',
                'document',
            ])->default('texte');

            // ── Fichier joint (si image ou document)
            $table->string('fichier_url')->nullable();

            // ── Lu
            $table->boolean('lu')->default(false);
            $table->timestamp('lu_le')->nullable();

            // ── Supprimé
            $table->softDeletes();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};