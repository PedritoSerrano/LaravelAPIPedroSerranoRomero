<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Usuario extends Model
{
    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'apellidos',
        'email',
        'contraseña',
        'tipo',
        'fecha_registro',
        'teléfono',
        'dirección',
        'número_reservas',
        'estado',
    ];

    protected $hidden = [
        'contraseña',
    ];

    protected $casts = [
        'fecha_registro' => 'date',
        'número_reservas' => 'integer',
    ];

    public $timestamps = true;

    // Relaciones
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
}
