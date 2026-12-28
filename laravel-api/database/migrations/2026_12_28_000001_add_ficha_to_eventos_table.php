<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CAMPOS = ['especies', 'cupo', 'terreno', 'garantia', 'incluye', 'ultimo_resultado'];

    public function up(): void
    {
        // Lo que un cazador necesita saber de la jornada antes de reservar.
        Schema::table('eventos', function (Blueprint $table) {
            $table->json('especies')->nullable();
            $table->string('cupo', 200)->nullable();
            $table->string('terreno', 20)->nullable();
            $table->string('garantia', 200)->nullable();
            $table->string('incluye', 200)->nullable();
            $table->string('ultimo_resultado', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('eventos', fn (Blueprint $table) => $table->dropColumn(self::CAMPOS));
    }
};
