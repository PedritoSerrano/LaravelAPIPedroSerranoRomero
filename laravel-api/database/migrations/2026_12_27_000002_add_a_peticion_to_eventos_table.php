<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Verdadero si la jornada nació de la petición de un cliente y no la ha publicado la finca.
        Schema::table('eventos', fn (Blueprint $table) => $table->boolean('a_peticion')->default(false));
    }

    public function down(): void
    {
        Schema::table('eventos', fn (Blueprint $table) => $table->dropColumn('a_peticion'));
    }
};
