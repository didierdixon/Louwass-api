<?php
// database/migrations/xxxx_create_avis_agences_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avis_agences', function (Blueprint $table) {
            $table->id();

            $table->foreignId('agence_id')
                  ->constrained('agences')
                  ->onDelete('cascade');
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            $table->integer('note')
                  ->comment('Note de 1 à 5');
            $table->text('commentaire')->nullable();

            // Un utilisateur ne peut laisser qu'un seul avis par agence
            $table->unique(['agence_id', 'user_id']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avis_agences');
    }
};