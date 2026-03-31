<?php
// database/migrations/xxxx_create_kyc_verifications_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_verifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Type de document
            $table->enum('type_document', [
                'cni',       // Carte Nationale d'Identité
                'passeport', // Passeport
                'rccm',      // Registre Commerce (agences)
            ]);

            // ── Fichiers uploadés
            $table->string('document_recto')->nullable()
                  ->comment('Photo recto CNI ou page principale passeport');
            $table->string('document_verso')->nullable()
                  ->comment('Photo verso CNI (optionnel pour passeport)');
            $table->string('selfie')->nullable()
                  ->comment('Selfie avec le document');

            // ── Informations extraites du document
            $table->string('nom_document')->nullable();
            $table->string('prenom_document')->nullable();
            $table->string('numero_document')->nullable();
            $table->date('date_naissance')->nullable();
            $table->date('date_expiration')->nullable();

            // ── Statut
            $table->enum('statut', [
                'en_attente',   // Soumis, pas encore traité
                'en_cours',     // En cours d'examen
                'approuve',     // KYC validé
                'rejete',       // KYC rejeté
            ])->default('en_attente');

            // ── Traitement admin
            $table->text('motif_rejet')->nullable();
            $table->foreignId('traite_par')
                  ->nullable()
                  ->constrained('users')
                  ->onDelete('set null');
            $table->timestamp('traite_le')->nullable();

            // ── Un seul KYC actif par utilisateur
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_verifications');
    }
};