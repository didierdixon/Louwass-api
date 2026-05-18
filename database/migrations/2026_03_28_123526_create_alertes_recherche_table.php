<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alertes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('nom')->nullable();
            $table->enum('transaction', ['location', 'vente', 'courte_duree'])->nullable();
            $table->string('type_bien')->nullable();
            $table->string('ville')->nullable();
            $table->string('quartier')->nullable();
            $table->decimal('prix_min', 12, 2)->nullable();
            $table->decimal('prix_max', 12, 2)->nullable();
            $table->integer('chambres_min')->nullable();
            $table->integer('surface_min')->nullable();
            $table->boolean('actif')->default(true);
            $table->boolean('email_notif')->default(true);
            $table->timestamp('derniere_notification')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertes');
    }
};
