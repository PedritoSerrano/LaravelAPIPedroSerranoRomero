<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->string('notas', 500)->nullable()->after('numero_personas');
            $table->decimal('precio_total', 10, 2)->default(0)->after('notas');
        });

        // Reservas anteriores: precio actual del evento por persona.
        DB::statement('UPDATE reservas SET precio_total = numero_personas * COALESCE(
            (SELECT precio FROM eventos WHERE eventos.id = reservas.id_evento), 0)');
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn(['notas', 'precio_total']);
        });
    }
};
