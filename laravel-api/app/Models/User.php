<?php

namespace App\Models;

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

    

    public function canCreateFincas(): bool
    {
        return in_array($this->role, ['admin', 'cazador', 'propietario']);
    }
}
