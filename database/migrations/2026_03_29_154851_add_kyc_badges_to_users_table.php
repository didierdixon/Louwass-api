<?php
// database/migrations/xxxx_add_kyc_badges_to_users_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // ── KYC
            $table->boolean('kyc_verifie')->default(false)->after('actif');
            $table->timestamp('kyc_verifie_le')->nullable()->after('kyc_verifie');

            // ── Score de fiabilité (0 à 100)
            $table->integer('score_fiabilite')->default(0)->after('kyc_verifie_le');

            // ── Préférences notifications (pour le module email)
            $table->json('preferences_notifications')->nullable()->after('score_fiabilite');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'kyc_verifie',
                'kyc_verifie_le',
                'score_fiabilite',
                'preferences_notifications',
            ]);
        });
    }
};