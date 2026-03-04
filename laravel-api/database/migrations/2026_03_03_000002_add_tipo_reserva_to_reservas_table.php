<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->string('tipo_reserva')->nullable()->after('estado'); // monteria | rececho | visita
            $table->unsignedInteger('numero_personas')->default(1)->after('tipo_reserva');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn(['tipo_reserva', 'numero_personas']);
        });
    }
};
