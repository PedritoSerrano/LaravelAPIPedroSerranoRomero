<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Finca extends Model
{
    /** Nombres antiguos que aún pueden enviar algunos clientes. */
    public const ESTADOS_ANTIGUOS = ['activo' => 'activa', 'inactivo' => 'inactiva'];

    protected $table = 'fincas';

    
    protected $fillable = [
        'id_propietario',
        'nombre',
        'ubicacion',
        'latitud',
        'longitud',
        'extension',
        'capacidad',
        'descripcion',
        'precio_base',
        'imagenes',
        'estado',
        'especies',
        'servicios',
        'normas',
        'senal_porcentaje',
        'dias_cancelacion',
        'instrucciones_pago',
        'admite_peticiones',
    ];

    protected $casts = [
        'latitud'     => 'float',
        'longitud'    => 'float',
        'extension'   => 'decimal:2',
        'capacidad'   => 'integer',
        'precio_base' => 'decimal:2',
        'imagenes'    => 'array',
        'especies'    => 'array',
        'servicios'   => 'array',
        'senal_porcentaje'  => 'integer',
        'dias_cancelacion'  => 'integer',
        'admite_peticiones' => 'boolean',
    ];

    // Solo los ve quien ya tiene una reserva y el propio organizador.
    protected $hidden = ['instrucciones_pago'];

    public $timestamps = true;

    /** Son opcionales en el formulario, pero la base de datos no admite nulos. */
    protected static function booted(): void
    {
        static::saving(function (Finca $finca) {
            foreach (['descripcion' => '', 'extension' => 0, 'precio_base' => 0] as $campo => $vacio) {
                $finca->{$campo} ??= $vacio;
            }
        });
    }

    protected function estado(): Attribute
    {
        return Attribute::set(fn (?string $valor) => self::ESTADOS_ANTIGUOS[$valor] ?? $valor);
    }

    /** Reservas que quedarían en el aire si la finca desapareciera. */
    public function tieneReservasPorDelante(): bool
    {
        return Reserva::porDelante()
            ->whereHas('evento', fn ($q) => $q->where('id_finca', $this->id))
            ->exists();
    }

    public function propietario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_propietario');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'id_finca');
    }
}
