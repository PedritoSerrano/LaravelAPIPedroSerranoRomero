<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nombre_comercial')->nullable();
            $table->timestamp('condiciones_aceptadas_en')->nullable();
        });

        Schema::table('fincas', function (Blueprint $table) {
            $table->unsignedTinyInteger('senal_porcentaje')->default(0);
            $table->unsignedSmallInteger('dias_cancelacion')->default(15);
            $table->string('instrucciones_pago', 500)->nullable();
            // Si es falso, solo se puede reservar en las jornadas publicadas.
            $table->boolean('admite_peticiones')->default(true);
        });

        Schema::table('reservas', function (Blueprint $table) {
            // Sin usuario: la apunta el organizador (teléfono, WhatsApp) o su cuenta se ha borrado.
            $table->unsignedBigInteger('id_usuario')->nullable()->change();
            $table->string('nombre_cliente')->nullable();
            $table->string('email_cliente')->nullable();
            $table->string('telefono_cliente', 30)->nullable();
            $table->decimal('senal', 10, 2)->default(0);
            $table->decimal('pagado', 10, 2)->default(0);
            // Se fija al reservar: si la finca cambia sus condiciones, esta reserva conserva las suyas.
            $table->date('cancelable_hasta')->nullable();
            $table->string('cancelada_por', 20)->nullable();
            $table->timestamp('cancelada_en')->nullable();
            // Cifrado: contiene documentos de identidad y licencias.
            $table->text('asistentes')->nullable();
            $table->json('puestos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['nombre_comercial', 'condiciones_aceptadas_en']));
        Schema::table('fincas', fn (Blueprint $table) => $table->dropColumn([
            'senal_porcentaje', 'dias_cancelacion', 'instrucciones_pago', 'admite_peticiones',
        ]));
        // id_usuario sigue admitiendo nulos: puede haber reservas sin usuario.
        Schema::table('reservas', fn (Blueprint $table) => $table->dropColumn([
            'nombre_cliente', 'email_cliente', 'telefono_cliente', 'senal', 'pagado',
            'cancelable_hasta', 'cancelada_por', 'cancelada_en', 'asistentes', 'puestos',
        ]));
    }
};
