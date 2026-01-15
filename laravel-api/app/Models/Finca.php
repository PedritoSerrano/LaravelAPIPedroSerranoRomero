<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Finca extends Model
{
    protected $table = 'fincas';
<<<<<<< HEAD

=======
    
>>>>>>> c0b5112c4756867d5a715f576e4ad13c6d8419ae
    protected $fillable = [
        'id_propietario',
        'nombre',
        'ubicación',
        'extensión',
        'descripción',
        'imágenes',
<<<<<<< HEAD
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
=======
        'estado'
    ];
>>>>>>> c0b5112c4756867d5a715f576e4ad13c6d8419ae
}
