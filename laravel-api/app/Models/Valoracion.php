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
        'puntuación',
        'comentario',
<<<<<<< HEAD
        'fecha_valoración',
    ];

    protected $casts = [
        'puntuación' => 'integer',
        'fecha_valoración' => 'date',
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
=======
        'fecha_valoración'
    ];
>>>>>>> c0b5112c4756867d5a715f576e4ad13c6d8419ae
}
