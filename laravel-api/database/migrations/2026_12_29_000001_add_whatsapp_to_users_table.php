<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aparte del teléfono, que solo ve quien tiene una reserva confirmada: este es público.
        Schema::table('users', fn (Blueprint $table) => $table->string('whatsapp', 15)->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('whatsapp'));
    }
};
