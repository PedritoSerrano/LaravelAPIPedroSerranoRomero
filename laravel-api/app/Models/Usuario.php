<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Usuario extends Model
{
    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'apellidos',
        'email',
        'contraseña',
        'tipo',
        'fecha_registro',
        'teléfono',
        'dirección',
        'número_reservas',
        'estado',
    ];
}
