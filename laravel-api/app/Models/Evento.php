<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'precio' => 'decimal:2',
        'plazas_max' => 'integer',
    ];

    public $timestamps = true;

    // Relaciones
    public function finca(): BelongsTo
    {
        return $this->belongsTo(Finca::class, 'id_finca');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'id_evento');
    }
}
