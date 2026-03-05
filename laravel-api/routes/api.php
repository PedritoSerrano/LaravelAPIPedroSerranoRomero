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
Route::get('/fincas/{id}/resenas', [FincaController::class, 'resenasFinca']);
Route::apiResource('eventos', EventoController::class);
Route::apiResource('reservas', ReservaController::class);
Route::apiResource('valoraciones', ValoracionController::class);
Route::apiResource('comprovantes', ComprovanteController::class);

// Ruta protegida con autenticación Sanctum
Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    $user = $request->user()->loadCount(['reservas', 'valoraciones', 'fincas']);
    return $user;
});

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('Comprovante', ComprovanteController::class);
    Route::apiResource('Evento', EventoController::class);
    Route::apiResource('Finca', FincaController::class);
    Route::apiResource('Reserva', ReservaController::class);
    Route::apiResource('Usuario', UsuarioController::class);
    Route::apiResource('Valoracion', ValoracionController:: class);

    // Rutas personalizadas del usuario autenticado
    Route::get('/mis-fincas', [FincaController::class, 'misFincas']);
    Route::post('/mis-fincas', [FincaController::class, 'storeMiFinca']);
    Route::patch('/mis-fincas/{id}/estado', [FincaController::class, 'cambiarEstadoFinca']);
    Route::patch('/mis-fincas/{id}', [FincaController::class, 'updateMiFinca']);
    Route::delete('/mis-fincas/{id}', [FincaController::class, 'eliminarMiFinca']);
    Route::get('/mis-reservas', [ReservaController::class, 'misReservas']);
    Route::post('/mis-reservas', [ReservaController::class, 'crearMiReserva']);
    Route::get('/mis-valoraciones', [ValoracionController::class, 'misValoraciones']);
    Route::post('/mis-valoraciones', [ValoracionController::class, 'crearMiValoracion']);
    Route::patch('/mi-perfil', [UsuarioController::class, 'updateMiPerfil']);
});