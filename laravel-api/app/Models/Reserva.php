<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\User;

class Reserva extends Model
{
    protected $table = 'reservas';

    protected $fillable = [
        'id_evento',
        'id_usuario',
        'fecha_reserva',
        'estado',
        'metodo_pago',
        'tipo_reserva',
        'numero_personas',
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
        return $this->belongsTo(User::class, 'id_usuario');
    }

    public function comprobante(): HasOne
    {
        return $this->hasOne(Comprovante::class, 'id_reserva');
    }

    public function valoraciones(): HasMany
    {
        return $this->hasMany(Valoracion::class, 'id_reserva');
    }
}
