<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evento extends Model
{
    protected $table = 'eventos';

    protected $fillable = [
        'id_finca',
        'tipo',
        'título',
        'descripción',
        'fecha_inicio',
        'fecha_fin',
        'precio',
        'plazas_max',
        'estado',
    ];
}
