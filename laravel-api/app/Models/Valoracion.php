<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Valoracion extends Model
{
    protected $table = 'valoracions';

    protected $fillable = [
        'id_reserva',
        'id_usuario',
        'puntuacion',
        'comentario',
        'fecha_valoracion',
    ];

    protected $casts = [
        'puntuacion' => 'integer',
        'fecha_valoracion' => 'date',
    ];

    public $timestamps = true;

    // Relaciones
    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class, 'id_reserva');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario');
    }
}
