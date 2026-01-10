<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Valoracion extends Model
{
    protected $table = 'valoracions';

    protected $fillable = [
        'id_reserva',
        'id_usuario',
        'puntuación',
        'comentario',
        'fecha_valoración',
    ];
}
