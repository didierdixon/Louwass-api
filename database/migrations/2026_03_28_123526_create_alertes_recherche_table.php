<?php
// database/migrations/xxxx_create_alertes_recherche_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertes_recherche', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Critères de l'alerte
            $table->string('nom')->nullable();
            $table->string('ville')->nullable();
            $table->string('quartier')->nullable();
            $table->enum('type', [
                'chambre', 'appartement', 'studio',
                'maison', 'villa', 'bureau', 'terrain'
            ])->nullable();
            $table->enum('transaction', ['location', 'vente'])->nullable();
            $table->decimal('prix_min', 12, 2)->nullable();
            $table->decimal('prix_max', 12, 2)->nullable();
            $table->integer('chambres_min')->nullable();
            $table->integer('surface_min')->nullable();

            // ── Notifications
            $table->boolean('active')->default(true);
            $table->timestamp('derniere_notification')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertes_recherche');
    }
};