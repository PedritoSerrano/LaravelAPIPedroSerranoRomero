<?php

namespace App\Models;

use App\Notifications\AvisoReserva;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Notification;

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
        'notas',
        'nombre_cliente',
        'email_cliente',
        'telefono_cliente',
        'pagado',
        'cancelada_por',
        'cancelada_en',
        'asistentes',
        'puestos',
    ];

    // Datos de identidad: solo salen donde se piden a propósito.
    protected $hidden = ['asistentes'];

    protected $attributes = [
        'numero_personas' => 1,
    ];

    protected $casts = [
        'fecha_reserva' => 'date',
        'numero_personas' => 'integer',
        'precio_total' => 'decimal:2',
        'senal' => 'decimal:2',
        'pagado' => 'decimal:2',
        'cancelada_en' => 'datetime',
        'cancelable_hasta' => 'date',
        'asistentes' => 'encrypted:array',
        'puestos' => 'array',
    ];

    protected static function booted(): void
    {
        // El total se fija al reservar: si el evento cambia de precio, lo ya reservado no cambia.
        static::saving(function (Reserva $reserva) {
            if (! $reserva->exists || $reserva->isDirty(['id_evento', 'numero_personas'])) {
                $evento = Evento::with('finca')->find($reserva->id_evento);
                $reserva->precio_total = round((float) $evento?->precio * $reserva->numero_personas, 2);
                $reserva->senal = round($reserva->precio_total * (int) $evento?->finca?->senal_porcentaje / 100, 2);
                $reserva->cancelable_hasta = $evento?->fecha_inicio?->copy()->subDays((int) $evento->finca?->dias_cancelacion);
            }
        });
    }

    public $timestamps = true;

    /** Las reservas que puede gestionar: todas si es administrador; si no, las de sus fincas. */
    public function scopeDe(Builder $consulta, User $usuario): void
    {
        if (! $usuario->isAdmin()) {
            $consulta->whereHas('evento.finca', fn ($q) => $q->where('id_propietario', $usuario->id));
        }
    }

    /** Vivas y sin celebrar. */
    public function scopePorDelante(Builder $consulta): void
    {
        $consulta->whereIn('estado', ['pendiente', 'confirmada'])
            ->whereHas('evento', fn ($q) => $q->whereDate('fecha_inicio', '>=', today()));
    }

    public function nombreCliente(): string
    {
        return $this->usuario ? trim("{$this->usuario->name} {$this->usuario->apellidos}") : ($this->nombre_cliente ?: 'Cliente');
    }

    public function pendienteDeSenal(): float
    {
        return max(0, round((float) $this->senal - (float) $this->pagado, 2));
    }

    public function cancelar(string $por): void
    {
        $this->update(['estado' => 'cancelada', 'cancelada_por' => $por, 'cancelada_en' => now()]);
    }

    /** Envía el correo cuando la respuesta ya ha salido, para no hacer esperar a quien reserva. */
    public function avisar(string $motivo): void
    {
        defer(fn () => $this->avisarAhora($motivo));
    }

    /** Si el correo falla queda en el registro de errores, pero la reserva no se ve afectada. */
    public function avisarAhora(string $motivo): void
    {
        $this->load(['evento.finca.propietario', 'usuario']);

        $destino = in_array($motivo, ['recibida', 'cancelada_por_cliente'], true)
            ? $this->evento->finca->propietario
            : ($this->usuario ?? ($this->email_cliente ? Notification::route('mail', $this->email_cliente) : null));

        rescue(fn () => $destino?->notify(new AvisoReserva($this, $motivo)));
    }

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
