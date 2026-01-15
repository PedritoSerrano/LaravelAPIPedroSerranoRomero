<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Finca extends Model
{
    protected $table = 'fincas';

    protected $fillable = [
        'id_propietario',
        'nombre',
        'ubicación',
        'extensión',
        'descripción',
        'imágenes',
        'estado',
    ];

    protected $casts = [
        'extensión' => 'decimal:2',
        'imágenes' => 'array',
    ];

    public $timestamps = true;

    // Relaciones
    public function propietario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_propietario');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'id_finca');
    }
}
