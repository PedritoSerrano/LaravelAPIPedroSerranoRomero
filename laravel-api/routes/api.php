<?php

use App\Http\Controllers\ComprovanteController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\FincaController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\ValoracionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
