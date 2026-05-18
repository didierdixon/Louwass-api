<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('locataire','proprietaire','agence','admin','super_admin') NOT NULL DEFAULT 'locataire'");
}

public function down(): void
{
    DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('locataire','proprietaire','agence','admin') NOT NULL DEFAULT 'locataire'");
}
};
