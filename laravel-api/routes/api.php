<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\ComprovanteController;
use App\Http\Controllers\EventoController;
use App\Http\Controllers\FincaController;
use App\Http\Controllers\ImportarJornadasController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\ValoracionController;
use App\Http\Middleware\RespuestaPublica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Públicas: acceso a la cuenta y catálogo de fincas.
// Cada límite lleva su nombre: sin él, Laravel los cuenta juntos y fallar la contraseña impediría recuperarla.
Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1,registro');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:20,1,entrar')->name('login');
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1,recuperar');
Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1,nueva-clave');

Route::middleware(RespuestaPublica::class)->group(function () {
    Route::apiResource('fincas', FincaController::class)->only(['index', 'show']);
    Route::get('/jornadas', [CatalogoController::class, 'jornadas']);
    Route::get('/organizadores/{id}', [CatalogoController::class, 'organizador']);
    Route::get('/fincas/{id}/jornadas', [FincaController::class, 'jornadasFinca']);
    Route::get('/fincas/{id}/resenas', [FincaController::class, 'resenasFinca']);
});

// Cerrar sesión se permite siempre, también con la cuenta suspendida.
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth:sanctum');

// Usuario con sesión y cuenta activa: solo sus propios datos.
Route::middleware(['auth:sanctum', 'activo', 'throttle:180,1,cuenta'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user()->loadCount(['reservas', 'valoraciones', 'fincas']);
    });
    Route::patch('/mi-perfil', [UsuarioController::class, 'updateMiPerfil']);
    Route::delete('/mi-perfil', [UsuarioController::class, 'borrarMiCuenta'])->middleware('throttle:10,1,baja');

    Route::get('/mis-fincas', [FincaController::class, 'misFincas']);
    Route::post('/mis-fincas', [FincaController::class, 'storeMiFinca'])->middleware('throttle:20,1,fotos');
    Route::patch('/mis-fincas/{id}/estado', [FincaController::class, 'cambiarEstadoFinca']);
    Route::patch('/mis-fincas/{id}', [FincaController::class, 'updateMiFinca'])->middleware('throttle:20,1,fotos');
    Route::delete('/mis-fincas/{id}', [FincaController::class, 'eliminarMiFinca']);

    Route::get('/mis-reservas', [ReservaController::class, 'misReservas']);
    Route::post('/mis-reservas', [ReservaController::class, 'crearMiReserva'])->middleware('throttle:20,1,reservar');
    Route::post('/mis-reservas/{id}/cancelar', [ReservaController::class, 'cancelarMiReserva']);
    Route::patch('/mis-reservas/{id}/asistentes', [ReservaController::class, 'guardarMisAsistentes']);

    Route::get('/mis-valoraciones', [ValoracionController::class, 'misValoraciones']);
    Route::post('/mis-valoraciones', [ValoracionController::class, 'crearMiValoracion']);
});

// Jornadas y reservas: el administrador ve todas y cada organizador, solo las de sus fincas.
Route::middleware(['auth:sanctum', 'activo', 'organizador', 'throttle:180,1,cuenta'])->group(function () {
    Route::apiResource('eventos', EventoController::class);
    Route::post('/eventos/importar', ImportarJornadasController::class);
    Route::post('/eventos/{id}/cancelar', [EventoController::class, 'cancelar']);
    Route::post('/eventos/{id}/sorteo', [EventoController::class, 'sortear']);
    Route::get('/eventos/{id}/asistentes', [EventoController::class, 'asistentes']);
    Route::apiResource('reservas', ReservaController::class);
});

// Panel de administración: gestión completa, solo para administradores.
Route::middleware(['auth:sanctum', 'activo', 'admin'])->group(function () {
    Route::apiResource('usuarios', UsuarioController::class);
    Route::apiResource('fincas', FincaController::class)->except(['index', 'show']);
    Route::apiResource('valoraciones', ValoracionController::class);
    Route::apiResource('comprovantes', ComprovanteController::class);
});
