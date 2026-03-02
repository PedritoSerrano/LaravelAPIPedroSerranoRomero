<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ComprovanteController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\FincaController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\ValoracionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Rutas de autenticación
Route::post('/register', [RegisteredUserController::class, 'store']);
Route::post('/login', [AuthenticatedSessionController::class, 'store']);
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth:sanctum');

// Rutas públicas sin autenticación
Route::apiResource('usuarios', UsuarioController::class);
Route::apiResource('fincas', FincaController::class);
Route::apiResource('eventos', EventoController::class);
Route::apiResource('reservas', ReservaController::class);
Route::apiResource('valoraciones', ValoracionController::class);
Route::apiResource('comprovantes', ComprovanteController::class);

// Ruta protegida con autenticación Sanctum
Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('Comprovante', ComprovanteController::class);
    Route::apiResource('Evento', EventoController::class);
    Route::apiResource('Finca', FincaController::class);
    Route::apiResource('Reserva', ReservaController::class);
    Route::apiResource('Usuario', UsuarioController::class);
    Route::apiResource('Valoracion', ValoracionController:: class);
});