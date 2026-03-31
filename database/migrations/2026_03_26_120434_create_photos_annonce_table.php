<?php
// database/migrations/xxxx_create_photos_annonce_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos_annonce', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annonce_id')
                  ->constrained('annonces')
                  ->onDelete('cascade');
            $table->string('url');
            $table->string('url_miniature')->nullable();
            $table->enum('type', ['photo', 'video'])->default('photo');
            $table->boolean('principale')->default(false);
            $table->integer('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos_annonce');
    }
};