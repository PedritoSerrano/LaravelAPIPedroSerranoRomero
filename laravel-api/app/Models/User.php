<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Finca;
use App\Models\Reserva;
use App\Models\Valoracion;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'apellidos',
        'estado',
        'telefono',
        'ubicacion',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relación: Un usuario puede tener muchas fincas (como propietario)
     */
    public function fincas(): HasMany
    {
        return $this->hasMany(Finca::class, 'id_propietario');
    }

    /**
     * Relación: Un usuario puede tener muchas reservas
     */
    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'id_usuario');
    }

    /**
     * Relación: Un usuario puede tener muchas valoraciones
     */
    public function valoraciones(): HasMany
    {
        return $this->hasMany(Valoracion::class, 'id_usuario');
    }

    /**
     * Verificar si el usuario es administrador
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Verificar si el usuario es cazador
     */
    public function isCazador(): bool
    {
        return $this->role === 'cazador';
    }

    /**
     * Verificar si el usuario es propietario
     */
    public function isPropietario(): bool
    {
        return $this->role === 'propietario';
    }

    /**
     * Verificar si el usuario es visitante
     */
    public function isVisitante(): bool
    {
        return $this->role === 'visitante';
    }

    /**
     * Verificar si el usuario puede crear fincas
     */
    public function canCreateFincas(): bool
    {
        return in_array($this->role, ['admin', 'cazador', 'propietario']);
    }
}
