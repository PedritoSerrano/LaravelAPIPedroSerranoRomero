<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
<<<<<<< HEAD
        'estado',
    ];

    protected $casts = [
        'fecha_emisión' => 'date',
        'precio' => 'decimal:2',
    ];

    public $timestamps = true;

    // Relaciones
    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_reserva');
    }
=======
        'estado'
    ];
>>>>>>> c0b5112c4756867d5a715f576e4ad13c6d8419ae
}
