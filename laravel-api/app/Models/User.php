<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Finca;
use App\Models\Reserva;
use App\Models\Valoracion;

class User extends Authenticatable
{
    
    use HasApiTokens, HasFactory, Notifiable;

    

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'apellidos',
        'estado',
        'telefono',
        'ubicacion',
        'nombre_comercial',
        'whatsapp',
    ];

    

    protected $hidden = [
        'password',
        'remember_token',
    ];

    

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'condiciones_aceptadas_en' => 'datetime',
        ];
    }

    

    public function fincas(): HasMany
    {
        return $this->hasMany(Finca::class, 'id_propietario');
    }

    

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'id_usuario');
    }

    

    public function valoraciones(): HasMany
    {
        return $this->hasMany(Valoracion::class, 'id_usuario');
    }

    

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    

    public function isCazador(): bool
    {
        return $this->role === 'cazador';
    }

    

    public function isPropietario(): bool
    {
        return $this->role === 'propietario';
    }

    

    public function isVisitante(): bool
    {
        return $this->role === 'visitante';
    }

    

    public function estaBloqueado(): bool
    {
        return in_array($this->estado, ['suspendido', 'inactivo'], true);
    }

    /** Puede usar el panel: administra la plataforma o gestiona fincas propias. */
    public function esOrganizador(): bool
    {
        return $this->isAdmin() || $this->isPropietario() || $this->fincas()->exists();
    }

    /** El nombre que ven los cazadores en las páginas públicas. */
    public function nombrePublico(): string
    {
        return $this->nombre_comercial ?: $this->name;
    }

    /** Lo único del organizador que se enseña sin cuenta. */
    public function fichaPublica(): array
    {
        return ['id' => $this->id, 'nombre' => $this->nombrePublico(), 'whatsapp' => $this->whatsapp];
    }

    /** El número como lo pide wa.me: solo cifras y con el prefijo del país. Sin prefijo, se entiende España. */
    public static function numeroWhatsapp(?string $escrito): ?string
    {
        $cifras = preg_replace('/^00|\D/', '', trim((string) $escrito));

        return preg_match('/^[6-9]\d{8}$/', $cifras) ? "34{$cifras}" : ($cifras ?: null);
    }

    /**
     * Borra la cuenta sin dejar a nadie colgado: sus reservas futuras se cancelan con aviso a la finca
     * y las pasadas se quedan en las cuentas del organizador, ya sin sus datos.
     */
    public function darDeBaja(): void
    {
        DB::transaction(function () {
            $this->reservas()->porDelante()->get()->each(function (Reserva $reserva) {
                $reserva->cancelar('cliente');
                $reserva->nombre_cliente = trim("{$this->name} {$this->apellidos}"); // Solo para el correo.
                $reserva->avisar('cancelada_por_cliente');
            });
            $this->reservas()->update([
                'id_usuario' => null, 'nombre_cliente' => 'Cuenta eliminada', 'asistentes' => null, 'notas' => null,
            ]);
            $this->tokens()->delete();
            $this->delete();
        });
    }

    public function tieneFincasConReservas(): bool
    {
        return $this->fincas->contains(fn (Finca $finca) => $finca->tieneReservasPorDelante());
    }

    public function canCreateFincas(): bool
    {
        return in_array($this->role, ['admin', 'cazador', 'propietario']);
    }
}
