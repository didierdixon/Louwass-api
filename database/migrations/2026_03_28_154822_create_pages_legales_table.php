<?php
// database/migrations/xxxx_create_pages_legales_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages_legales', function (Blueprint $table) {
            $table->id();

            $table->enum('type', [
                'cgu',               // Conditions générales d'utilisation
                'confidentialite',   // Politique de confidentialité
                'mentions_legales',  // Mentions légales
                'cookies',           // Politique des cookies
                'a_propos',          // À propos
            ])->unique();

            $table->string('titre');
            $table->longText('contenu');
            $table->string('version')->default('1.0');
            $table->timestamp('mise_a_jour_le')->nullable();
            $table->boolean('actif')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages_legales');
    }
};