<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annonce_id')->constrained('annonces')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->date('date_arrivee');
            $table->date('date_depart');
            $table->integer('nb_nuits');
            $table->decimal('prix_par_nuit', 12, 2);
            $table->decimal('prix_total', 12, 2);
            $table->integer('nb_voyageurs')->default(1);
            $table->text('message')->nullable();
            $table->enum('statut', [
                'en_attente',
                'confirmee',
                'annulee',
                'terminee',
                'refusee'
            ])->default('en_attente');
            $table->string('motif_annulation')->nullable();
            $table->timestamp('confirmee_le')->nullable();
            $table->timestamp('annulee_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
