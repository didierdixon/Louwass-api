<?php
// database/migrations/xxxx_create_favoris_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favoris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');
            $table->foreignId('annonce_id')
                  ->constrained('annonces')
                  ->onDelete('cascade');
            $table->timestamps();

            // Un utilisateur ne peut pas mettre
            // la même annonce en favori deux fois
            $table->unique(['user_id', 'annonce_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favoris');
    }
};