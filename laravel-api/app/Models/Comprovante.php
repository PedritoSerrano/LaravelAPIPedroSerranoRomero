<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comprovante extends Model
{
    protected $table = 'comprovantes';

    protected $fillable = [
        'id_reserva',
        'fecha_emisión',
        'precio',
        'método_pago',
        'referencia_pago',
        'archivo',
        'estado',
    ];
}
