<?php

use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('usuario:hacer-admin {email}', function (string $email) {
    $usuario = User::where('email', $email)->first();

    if (! $usuario) {
        $this->error("No existe ningún usuario con el email {$email}.");

        return 1;
    }

    $usuario->update(['role' => 'admin']);
    $this->info("{$email} ya es administrador.");

    return 0;
})->purpose('Da permisos de administrador a un usuario ya registrado');

Artisan::command('reservas:diario', function () {
    $manana = Reserva::where('estado', 'confirmada')
        ->whereHas('evento', fn ($q) => $q->whereDate('fecha_inicio', today()->addDay()))->get();
    $manana->each->avisarAhora('recordatorio');

    // Al día siguiente de la jornada el cliente ya puede dejar su reseña.
    $hechas = Reserva::where('estado', 'confirmada')
        ->whereHas('evento', fn ($q) => $q->whereDate('fecha_inicio', '<', today()))
        ->update(['estado' => 'completada']);

    // Los documentos de los asistentes no se guardan más de un año después de la jornada.
    $borradas = Reserva::whereNotNull('asistentes')
        ->whereHas('evento', fn ($q) => $q->whereDate('fecha_inicio', '<', today()->subYear()))
        ->update(['asistentes' => null]);

    $this->info("Recordatorios: {$manana->count()}. Completadas: {$hechas}. Datos de asistentes borrados: {$borradas}.");
})->purpose('Recuerda las jornadas de mañana, completa las pasadas y borra datos personales antiguos');

Schedule::command('reservas:diario')->dailyAt('08:00')->withoutOverlapping();
