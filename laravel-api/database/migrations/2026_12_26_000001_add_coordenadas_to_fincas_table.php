<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Punto de la finca en el mapa. Es opcional: las fincas sin punto siguen saliendo en la lista.
        Schema::table('fincas', function (Blueprint $table) {
            $table->decimal('latitud', 9, 6)->nullable()->after('ubicacion');
            $table->decimal('longitud', 9, 6)->nullable()->after('latitud');
        });
    }

    public function down(): void
    {
        Schema::table('fincas', function (Blueprint $table) {
            $table->dropColumn(['latitud', 'longitud']);
        });
    }
};
