<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fincas', function (Blueprint $table) {
            $table->json('especies')->nullable()->after('imagenes');
            $table->json('servicios')->nullable()->after('especies');
            $table->text('normas')->nullable()->after('servicios');
        });
    }

    public function down(): void
    {
        Schema::table('fincas', function (Blueprint $table) {
            $table->dropColumn(['especies', 'servicios', 'normas']);
        });
    }
};
