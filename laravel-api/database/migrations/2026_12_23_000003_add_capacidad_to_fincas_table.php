<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cazadores por jornada. Sin valor, se usan las plazas por defecto de la reserva.
        Schema::table('fincas', function (Blueprint $table) {
            $table->unsignedSmallInteger('capacidad')->nullable()->after('extension');
        });
    }

    public function down(): void
    {
        Schema::table('fincas', function (Blueprint $table) {
            $table->dropColumn('capacidad');
        });
    }
};
