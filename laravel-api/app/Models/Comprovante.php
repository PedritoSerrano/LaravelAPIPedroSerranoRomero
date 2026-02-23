<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comprovante extends Model
{
    protected $table = 'comprovantes';

    protected $fillable = [
        'id_reserva',
        'fecha_emision',
        'precio',
        'metodo_pago',
        'referencia_pago',
        'archivo',
        'estado',
    ];

    protected $casts = [
        'fecha_emision' => 'date',
        'precio' => 'decimal:2',
    ];

    public $timestamps = true;

    // Relaciones
    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_reserva');
    }
}
