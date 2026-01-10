<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reserva extends Model
{
    protected $table = 'reservas';

    protected $fillable = [
        'id_evento',
        'id_usuario',
        'id_comprobante',
        'fecha_reserva',
        'estado',
        'método_pago',
    ];
}
