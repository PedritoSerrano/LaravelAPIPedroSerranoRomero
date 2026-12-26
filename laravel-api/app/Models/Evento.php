<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evento extends Model
{
    public const NOMBRES = ['monteria' => 'Montería', 'rececho' => 'Rececho', 'visita' => 'Visita'];

    protected $table = 'eventos';

    protected $fillable = [
        'id_finca',
        'tipo',
        'titulo',
        'descripcion',
        'fecha_inicio',
        'fecha_fin',
        'precio',
        'plazas_max',
        'estado',
        'a_peticion',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'precio' => 'decimal:2',
        'plazas_max' => 'integer',
        'a_peticion' => 'boolean',
    ];

    public $timestamps = true;

    
    public function finca(): BelongsTo
    {
        return $this->belongsTo(Finca::class, 'id_finca');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'id_evento');
    }

    /** Las jornadas que puede gestionar: todas si es administrador; si no, las de sus fincas. */
    public function scopeDe(Builder $consulta, User $usuario): void
    {
        if (! $usuario->isAdmin()) {
            $consulta->whereHas('finca', fn ($q) => $q->where('id_propietario', $usuario->id));
        }
    }

    /** Abiertas, por delante y en fincas activas, con las plazas ya ocupadas. Las pedidas por un cliente, solo si la finca ha aceptado. */
    public function scopePublicas(Builder $consulta): void
    {
        $consulta->where('estado', 'activo')
            ->whereDate('fecha_inicio', '>=', today())
            ->whereHas('finca', fn ($q) => $q->where('estado', 'activa'))
            ->where(fn ($q) => $q->where('a_peticion', false)
                ->orWhereHas('reservas', fn ($r) => $r->where('estado', 'confirmada')))
            ->withSum(['reservas as ocupadas' => fn ($q) => $q->where('estado', '!=', 'cancelada')], 'numero_personas')
            ->orderBy('fecha_inicio')
            ->orderBy('id');
    }

    /** Lo que se enseña a quien no tiene cuenta. Necesita la suma "ocupadas" del ámbito "publicas". */
    public function resumen(bool $conFinca = false): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo,
            'fecha' => $this->fecha_inicio->toDateString(),
            'precio' => $this->precio,
            'plazas_max' => $this->plazas_max,
            'plazas_libres' => max(0, $this->plazas_max - (int) $this->ocupadas),
        ] + ($conFinca ? ['finca' => $this->finca->only(['id', 'nombre', 'ubicacion', 'imagenes'])] : []);
    }

    /** Las reservas canceladas no ocupan plaza; las pendientes, sí. */
    public function plazasOcupadas(?Reserva $sinContar = null): int
    {
        return (int) $this->reservas()
            ->where('estado', '!=', 'cancelada')
            ->when($sinContar, fn ($consulta) => $consulta->whereKeyNot($sinContar->getKey()))
            ->sum('numero_personas');
    }

    public function plazasLibres(?Reserva $sinContar = null): int
    {
        return max(0, $this->plazas_max - $this->plazasOcupadas($sinContar));
    }
}
