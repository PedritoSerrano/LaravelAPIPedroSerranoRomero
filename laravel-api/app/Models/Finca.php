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
        'ubicacion',
        'extension',
        'descripcion',
        'precio_base',
        'imagenes',
        'estado',
    ];

    protected $casts = [
        'extension'   => 'decimal:2',
        'precio_base' => 'decimal:2',
        'imagenes'    => 'array',
    ];

    public $timestamps = true;

    public function propietario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_propietario');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class, 'id_finca');
    }
}
