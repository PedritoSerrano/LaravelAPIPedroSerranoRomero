<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Añadimos las columnas que nos faltan
            $table->string('apellidos')->nullable();
            $table->string('telefono')->nullable();
            $table->string('estado')->default('activo');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Si nos arrepentimos, borramos las columnas
            $table->dropColumn(['apellidos', 'telefono', 'estado']);
        });
    }
};
