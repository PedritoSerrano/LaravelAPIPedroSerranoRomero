<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reserva extends Model
{
    protected $table = 'reservas';

    protected $fillable = [
        'id_evento',
        'id_usuario',
<<<<<<< HEAD
        'fecha_reserva',
        'estado',
        'método_pago',
    ];

    protected $casts = [
        'fecha_reserva' => 'date',
    ];

    public $timestamps = true;

    // Relaciones
    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class, 'id_evento');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario');
    }

    public function comprobante(): HasOne
    {
        return $this->hasOne(Comprovante::class, 'id_reserva');
    }

    public function valoraciones(): HasMany
    {
        return $this->hasMany(Valoracion::class, 'id_reserva');
    }
=======
        'id_comprobante',
        'fecha_reserva',
        'estado',
        'método_pago'
    ];
>>>>>>> c0b5112c4756867d5a715f576e4ad13c6d8419ae
}
