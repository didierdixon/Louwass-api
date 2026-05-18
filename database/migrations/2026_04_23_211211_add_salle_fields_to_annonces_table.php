<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ajouter 'salle' au enum type
        DB::statement("ALTER TABLE annonces MODIFY COLUMN type ENUM('chambre','appartement','studio','maison','villa','bureau','terrain','salle','autre') NOT NULL");

        // 2. Ajouter les champs spécifiques salle
        Schema::table('annonces', function (Blueprint $table) {
            $table->integer('capacite')->nullable()->after('surface')->comment('Nombre de personnes max');
            $table->boolean('sonorisation')->default(false)->after('balcon');
            $table->boolean('eclairage_evenementiel')->default(false)->after('sonorisation');
            $table->boolean('cuisine_traiteur')->default(false)->after('eclairage_evenementiel');
            $table->boolean('espace_exterieur')->default(false)->after('cuisine_traiteur');
            $table->boolean('salle_vip')->default(false)->after('espace_exterieur');
            $table->boolean('groupe_electrogene')->default(false)->after('salle_vip');
            $table->boolean('tables_chaises')->default(false)->after('groupe_electrogene');
            $table->boolean('decoration')->default(false)->after('tables_chaises');
            $table->boolean('vestiaire')->default(false)->after('decoration');
            $table->boolean('ecran_projecteur')->default(false)->after('vestiaire');
        });
    }

    public function down(): void
    {
        Schema::table('annonces', function (Blueprint $table) {
            $table->dropColumn([
                'capacite', 'sonorisation', 'eclairage_evenementiel',
                'cuisine_traiteur', 'espace_exterieur', 'salle_vip',
                'groupe_electrogene', 'tables_chaises', 'decoration',
                'vestiaire', 'ecran_projecteur',
            ]);
        });

        DB::statement("ALTER TABLE annonces MODIFY COLUMN type ENUM('chambre','appartement','studio','maison','villa','bureau','terrain','autre') NOT NULL");
    }
};
