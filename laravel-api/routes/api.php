<?php
require __DIR__ . '/auth.php';

use App\Http\Controllers\SecuenciaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    Route::apiResource('Comprovante', ComprovanteController::class);
    Route::apiResource('Evento', EventoController::class);
    Route::apiResource('Finca', FincaController::class);
    Route::apiResource('Reserva', ReservaController::class);
    Route::apiResource('User', UserController::class);
    Route::apiResource('Usuario', UsuarioController::class);
    Route::apiResource('Valoracion', ValoracionController::class);
    return $request->user();
});

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('secuencias', SecuenciaController::class);
});
