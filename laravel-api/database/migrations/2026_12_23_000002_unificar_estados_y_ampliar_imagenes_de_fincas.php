<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Con 255 caracteres solo cabían las rutas de unas pocas fotos.
        Schema::table('fincas', function (Blueprint $table) {
            $table->text('imagenes')->nullable()->change();
        });

        // Quedan tres estados: activa, pausada e inactiva.
        DB::table('fincas')->where('estado', 'activo')->update(['estado' => 'activa']);
        DB::table('fincas')->where('estado', 'inactivo')->update(['estado' => 'inactiva']);
        DB::table('fincas')->where('estado', 'pendiente')->update(['estado' => 'pausada']);
    }

    public function down(): void
    {
        // No se revierte: volver a 255 caracteres podría cortar listas de fotos ya guardadas.
    }
};
