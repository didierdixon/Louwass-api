<?php
// database/migrations/xxxx_create_annonces_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annonces', function (Blueprint $table) {
            $table->id();

            // ── Propriétaire
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Localisation
            $table->foreignId('quartier_id')
                  ->nullable()
                  ->constrained('quartiers')
                  ->onDelete('set null');
            $table->string('adresse')->nullable();
            $table->string('ville')->default('Dakar');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // ── Informations principales
            $table->string('titre');
            $table->string('slug')->unique();
            $table->text('description')->nullable();

            // ── Type
            $table->enum('type', [
                'chambre',
                'appartement',
                'studio',
                'maison',
                'villa',
                'bureau',
                'terrain',
                'autre'
            ]);

            // ── Transaction
            $table->enum('transaction', ['location', 'vente']);

            // ── Prix
            $table->decimal('prix', 12, 2);
            $table->string('devise')->default('FCFA');
            $table->integer('caution')->nullable()
                  ->comment('Nombre de mois de caution');

            // ── Caractéristiques
            $table->integer('chambres')->default(0);
            $table->integer('salles_de_bain')->default(0);
            $table->integer('surface')->nullable()
                  ->comment('Surface en m²');

            // ── Équipements (booléens)
            $table->boolean('meuble')->default(false);
            $table->boolean('parking')->default(false);
            $table->boolean('piscine')->default(false);
            $table->boolean('climatisation')->default(false);
            $table->boolean('gardien')->default(false);
            $table->boolean('wifi')->default(false);
            $table->boolean('terrasse')->default(false);
            $table->boolean('ascenseur')->default(false);
            $table->boolean('cuisine_equipee')->default(false);
            $table->boolean('balcon')->default(false);

            // ── Contact
            $table->string('telephone_contact')->nullable();
            $table->string('whatsapp_contact')->nullable();
            $table->string('email_contact')->nullable();
            $table->string('nom_proprietaire')->nullable();

            // ── Statut
            $table->enum('statut', [
                'en_attente',   // En attente de validation admin
                'actif',        // Visible publiquement
                'loue',         // Déjà loué
                'vendu',        // Déjà vendu
                'suspendu',     // Suspendu par admin
                'expire'        // Annonce expirée
            ])->default('en_attente');

            // ── Sponsoring
            $table->boolean('sponsorise')->default(false);
            $table->timestamp('sponsorise_jusqu_au')->nullable();

            // ── Statistiques
            $table->integer('nb_vues')->default(0);
            $table->integer('nb_contacts')->default(0);
            $table->integer('nb_favoris')->default(0);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annonces');
    }
};