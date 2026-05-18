<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('prix', 12, 2)->default(0);
            $table->string('devise')->default('FCFA');
            $table->enum('periode', ['mensuel', 'annuel'])->default('mensuel');
            $table->integer('max_annonces')->default(3);
            $table->integer('max_photos')->default(5);
            $table->integer('sponsorings_offerts')->default(0);
            $table->integer('reduction_sponsoring')->default(0);
            $table->boolean('badge_pro')->default(false);
            $table->boolean('badge_agence')->default(false);
            $table->boolean('stats_avancees')->default(false);
            $table->boolean('page_vitrine')->default(false);
            $table->boolean('support_prioritaire')->default(false);
            $table->boolean('priorite_recherche')->default(false);
            $table->boolean('actif')->default(true);
            $table->integer('ordre')->default(0);
            $table->timestamps();
        });

        // Insérer les 3 plans
        DB::table('plans')->insert([
            [
                'nom' => 'Essentiel',
                'slug' => 'essentiel',
                'description' => 'Idéal pour le petit propriétaire',
                'prix' => 0,
                'devise' => 'FCFA',
                'periode' => 'mensuel',
                'max_annonces' => 3,
                'max_photos' => 5,
                'sponsorings_offerts' => 0,
                'reduction_sponsoring' => 0,
                'badge_pro' => false,
                'badge_agence' => false,
                'stats_avancees' => false,
                'page_vitrine' => false,
                'support_prioritaire' => false,
                'priorite_recherche' => false,
                'actif' => true,
                'ordre' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nom' => 'Pro',
                'slug' => 'pro',
                'description' => 'Pour le bailleur actif ou petit agent',
                'prix' => 5000,
                'devise' => 'FCFA',
                'periode' => 'mensuel',
                'max_annonces' => 15,
                'max_photos' => 10,
                'sponsorings_offerts' => 1,
                'reduction_sponsoring' => 10,
                'badge_pro' => true,
                'badge_agence' => false,
                'stats_avancees' => true,
                'page_vitrine' => false,
                'support_prioritaire' => false,
                'priorite_recherche' => true,
                'actif' => true,
                'ordre' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nom' => 'Agence',
                'slug' => 'agence',
                'description' => 'Pour les agences immobilières',
                'prix' => 15000,
                'devise' => 'FCFA',
                'periode' => 'mensuel',
                'max_annonces' => 999,
                'max_photos' => 10,
                'sponsorings_offerts' => 2,
                'reduction_sponsoring' => 20,
                'badge_pro' => true,
                'badge_agence' => true,
                'stats_avancees' => true,
                'page_vitrine' => true,
                'support_prioritaire' => true,
                'priorite_recherche' => true,
                'actif' => true,
                'ordre' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
