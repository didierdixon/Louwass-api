<?php
// database/migrations/xxxx_create_notifications_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            // ── Destinataire
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->onDelete('cascade');

            // ── Type de notification
            $table->enum('type', [
                'nouvelle_visite',       // Nouvelle demande de visite reçue
                'visite_confirmee',      // Visite confirmée par le propriétaire
                'visite_annulee',        // Visite annulée
                'nouveau_message',       // Nouveau message reçu
                'annonce_validee',       // Annonce validée par l'admin
                'annonce_rejetee',       // Annonce rejetée par l'admin
                'annonce_suspendue',     // Annonce suspendue
                'nouvelle_annonce',      // Nouvelle annonce correspondant à une alerte
                'favori_dispo',          // Annonce en favori de nouveau disponible
                'signalement_traite',    // Signalement traité par l'admin
                'abonnement_expire',     // Abonnement agence bientôt expiré
                'systeme',               // Notification système générale
            ]);

            // ── Contenu
            $table->string('titre');
            $table->text('message');

            // ── Données supplémentaires (lien vers la ressource)
            $table->json('data')->nullable();

            // ── Lu / non lu
            $table->boolean('lu')->default(false);
            $table->timestamp('lu_le')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};