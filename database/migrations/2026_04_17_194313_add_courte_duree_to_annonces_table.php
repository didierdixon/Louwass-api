<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ajouter 'courte_duree' au enum transaction
        DB::statement("ALTER TABLE annonces MODIFY COLUMN transaction ENUM('location', 'vente', 'courte_duree') NOT NULL");

        // 2. Ajouter les champs spécifiques courte durée
        Schema::table('annonces', function (Blueprint $table) {
            $table->decimal('prix_par_nuit', 12, 2)->nullable()->after('caution');
            $table->integer('nuits_minimum')->default(1)->after('prix_par_nuit');
            $table->time('heure_checkin')->nullable()->after('nuits_minimum');
            $table->time('heure_checkout')->nullable()->after('heure_checkin');
        });
    }

    public function down(): void
    {
        Schema::table('annonces', function (Blueprint $table) {
            $table->dropColumn(['prix_par_nuit', 'nuits_minimum', 'heure_checkin', 'heure_checkout']);
        });

        DB::statement("ALTER TABLE annonces MODIFY COLUMN transaction ENUM('location', 'vente') NOT NULL");
    }
};
