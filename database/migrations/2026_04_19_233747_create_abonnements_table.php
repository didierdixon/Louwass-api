<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abonnements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('plan_id')->constrained('plans')->onDelete('cascade');
            $table->date('debut');
            $table->date('fin');
            $table->enum('statut', [
                'actif',
                'expire',
                'annule',
                'essai',
            ])->default('actif');
            $table->string('methode_paiement')->nullable();
            $table->string('reference_paiement')->nullable();
            $table->decimal('montant_paye', 12, 2)->default(0);
            $table->boolean('renouvellement_auto')->default(false);
            $table->timestamp('annule_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abonnements');
    }
};
